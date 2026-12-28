<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Multi-driver PDO Database Layer.
 * Primary target: Oracle Database 12c/19c/21c/23ai via PDO_OCI / OCI8.
 * Development fallback: SQLite. Optional alternative: MySQL 8.0+.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';
    private static int $txDepth = 0;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $default = (string) Application::config('database.default', 'sqlite');
        $cfg = Application::config("database.connections.{$default}");
        if (!is_array($cfg)) {
            throw new RuntimeException("Database connection [{$default}] is not configured.");
        }

        self::$driver = (string) ($cfg['driver'] ?? $default);

        try {
            if (self::$driver === 'oci') {
                if (!extension_loaded('pdo_oci') && !extension_loaded('oci8')) {
                    throw new RuntimeException(
                        'Oracle OCI8 / PDO_OCI extension is not installed in this PHP runtime. ' .
                        'See docs/ORACLE_SETUP.md to enable ext-oci8/ext-pdo_oci or switch DB_CONNECTION=sqlite for local development.'
                    );
                }
                $service = $cfg['service_name'] ?: $cfg['database'];
                $tns = sprintf(
                    '(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=%s)(PORT=%s))(CONNECT_DATA=(SERVICE_NAME=%s)))',
                    $cfg['host'],
                    $cfg['port'],
                    $service
                );
                $dsn = "oci:dbname={$tns};charset=" . ($cfg['charset'] ?? 'AL32UTF8');
                self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_CASE               => PDO::CASE_LOWER,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                self::$pdo->exec("ALTER SESSION SET NLS_DATE_FORMAT = 'YYYY-MM-DD' NLS_TIMESTAMP_FORMAT = 'YYYY-MM-DD HH24:MI:SS'");
            } elseif (self::$driver === 'mysql') {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $cfg['host'],
                    $cfg['port'],
                    $cfg['database'],
                    $cfg['charset'] ?? 'utf8mb4'
                );
                self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } else {
                $dbPath = (string) $cfg['database'];
                if ($dbPath !== ':memory:' && !preg_match('/^[a-zA-Z]:[\\\\\/]|^\//', $dbPath)) {
                    $dbPath = base_path($dbPath);
                }
                if ($dbPath !== ':memory:') {
                    $dir = dirname($dbPath);
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                }
                self::$pdo = new PDO("sqlite:{$dbPath}", null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                self::$pdo->exec('PRAGMA journal_mode = WAL;');
                self::$pdo->exec('PRAGMA busy_timeout = 5000;');
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }

        return self::$pdo;
    }

    public static function driver(): string
    {
        if (self::$pdo === null) {
            self::$driver = (string) Application::config('database.default', 'sqlite');
        }
        return self::$driver;
    }

    public static function reset(?PDO $pdo = null, string $driver = 'sqlite'): void
    {
        self::$pdo = $pdo;
        self::$driver = $driver;
        self::$txDepth = 0;
    }

    public static function select(string $sql, array $params = []): array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows ?: [];
    }

    public static function selectOne(string $sql, array $params = []): ?array
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public static function scalar(string $sql, array $params = []): mixed
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        return $val === false ? null : $val;
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $placeholders = array_fill(0, count($cols), '?');
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $cols),
            implode(', ', $placeholders)
        );
        $pdo = self::connection();
        if (self::driver() === 'oci') {
            $sql .= ' RETURNING id INTO :__insert_id';
            $stmt = $pdo->prepare($sql);
            $i = 1;
            foreach ($data as $v) {
                $stmt->bindValue($i++, $v);
            }
            $newId = 0;
            $stmt->bindParam(':__insert_id', $newId, PDO::PARAM_INT | PDO::PARAM_INPUT_OUTPUT, 32);
            $stmt->execute();
            return (int) $newId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));
        return (int) $pdo->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $col) {
            $sets[] = "{$col} = ?";
        }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $sets), $where);
        $stmt = self::connection()->prepare($sql);
        $stmt->execute(array_merge(array_values($data), $whereParams));
        return $stmt->rowCount();
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $isOuter = self::$txDepth === 0;
        if ($isOuter) {
            $pdo->beginTransaction();
        }
        self::$txDepth++;
        try {
            $result = $callback();
            self::$txDepth--;
            if ($isOuter) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            self::$txDepth = max(0, self::$txDepth - 1);
            if ($isOuter && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function paginate(string $baseSql, string $countSql, array $params, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $total = (int) (self::scalar($countSql, $params) ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        if (self::driver() === 'oci') {
            $sql = "{$baseSql} OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY";
        } else {
            $sql = "{$baseSql} LIMIT {$perPage} OFFSET {$offset}";
        }

        return [
            'data'        => self::select($sql, $params),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'from'        => $total > 0 ? $offset + 1 : 0,
            'to'          => min($total, $offset + $perPage),
        ];
    }

    public static function nowExpression(): string
    {
        return match (self::driver()) {
            'oci'   => 'CURRENT_TIMESTAMP',
            'mysql' => 'NOW()',
            default => "datetime('now')",
        };
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function monthExpr(string $column): string
    {
        return match (self::driver()) {
            'oci'   => "TO_CHAR({$column}, 'YYYY-MM')",
            'mysql' => "DATE_FORMAT({$column}, '%Y-%m')",
            default => "strftime('%Y-%m', {$column})",
        };
    }
}
