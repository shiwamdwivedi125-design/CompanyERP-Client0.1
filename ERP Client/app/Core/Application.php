<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Core Application bootstrapper — loads .env, configs, autoloading, timezone, and error handling.
 */
final class Application
{
    private static array $configs = [];
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        self::loadEnv(base_path('.env'));
        self::loadConfigs();

        date_default_timezone_set((string) self::config('app.timezone', 'Asia/Kolkata'));

        set_exception_handler([self::class, 'handleException']);
        self::validateProductionConfiguration();
    }

    public static function productionIssues(): array
    {
        $issues = [];
        $environment = strtolower((string) self::config('app.env', 'local'));
        if ($environment !== 'production') {
            return $issues;
        }

        if ((bool) self::config('app.debug', false)) {
            $issues[] = 'APP_DEBUG must be false in production.';
        }
        if ((bool) self::config('app.demo_mode', false)) {
            $issues[] = 'DEMO_MODE must be false in production.';
        }

        $key = (string) self::config('app.key', '');
        $developmentKeys = [
            'base64:TGVkZ2VyQ29yZUVSUDIwMjZTZWNyZXRLZXlDaGFuZ2VNZSE=',
            'LedgerCoreERP2026SecretKeyChangeMe',
        ];
        if ($key === '' || in_array($key, $developmentKeys, true)) {
            $issues[] = 'APP_KEY contains the development key and must be replaced.';
        }

        $database = (string) self::config('database.default', 'sqlite');
        if ($database !== 'oracle' && $database !== 'mysql') {
            $issues[] = 'Production database must use Oracle or MySQL; SQLite is only a development fallback.';
        }
        if ($database === 'oracle') {
            $oracle = self::config('database.connections.oracle', []);
            if (!extension_loaded('pdo_oci') && !extension_loaded('oci8')) {
                $issues[] = 'The PHP OCI8 / PDO_OCI extension is not installed on this server.';
            }
            if (!is_array($oracle) || trim((string) ($oracle['password'] ?? '')) === '') {
                $issues[] = 'ORACLE_PASSWORD is required for Oracle production deployment.';
            }
            if (!is_array($oracle) || trim((string) ($oracle['username'] ?? '')) === '') {
                $issues[] = 'ORACLE_USERNAME is required for Oracle production deployment.';
            }
        }
        if ($database === 'mysql') {
            $mysql = self::config('database.connections.mysql', []);
            if (!is_array($mysql) || trim((string) ($mysql['password'] ?? '')) === '') {
                $issues[] = 'MYSQL_PASSWORD is required for MySQL production deployment.';
            }
        }

        $mailer = strtolower((string) env('MAIL_MAILER', 'log'));
        if ($mailer === 'log') {
            $issues[] = 'SMTP is not configured: MAIL_MAILER must use an SMTP-enabled mailer.';
        }

        $gateway = strtolower((string) env('PAYMENT_GATEWAY', 'disabled'));
        if ($gateway !== 'disabled' && $gateway !== 'razorpay' && $gateway !== 'stripe') {
            $issues[] = 'PAYMENT_GATEWAY must be disabled, razorpay, or stripe.';
        }

        $url = strtolower((string) self::config('app.url', ''));
        if (!str_starts_with($url, 'https://')) {
            $issues[] = 'APP_URL must use HTTPS in production.';
        }

        return $issues;
    }

    private static function validateProductionConfiguration(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $issues = self::productionIssues();
        if ($issues) {
            throw new \RuntimeException('Production configuration is incomplete: ' . implode(' ', $issues));
        }
    }

    public static function loadEnv(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $name = trim(substr($trimmed, 0, $pos));
            $value = trim(substr($trimmed, $pos + 1));
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }
            if (!array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
                putenv("{$name}={$value}");
            }
        }
    }

    private static function loadConfigs(): void
    {
        $dir = base_path('config');
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            self::$configs[$name] = require $file;
        }
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $cursor = self::$configs;
        foreach ($parts as $part) {
            if (!is_array($cursor) || !array_key_exists($part, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$part];
        }
        return $cursor;
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $dir = base_path('storage/logs');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context ? json_encode($context, JSON_UNESCAPED_SLASHES) : ''
        );
        @file_put_contents($dir . DIRECTORY_SEPARATOR . 'app.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function handleException(Throwable $e): void
    {
        self::log('error', $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
            exit(1);
        }

        $debug = (bool) self::config('app.debug', false);
        http_response_code(500);

        $isJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/api/');

        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => $debug ? $e->getMessage() : 'An internal server error occurred.',
                'trace'   => $debug ? $e->getFile() . ':' . $e->getLine() : null,
            ]);
            exit;
        }

        header('Content-Type: text/html; charset=utf-8');
        $msg = $debug ? e($e->getMessage()) . '<pre style="text-align:left;background:#f8fafc;padding:12px;border-radius:8px;overflow:auto;font-size:12px">' . e($e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString()) . '</pre>' : 'Something went wrong while processing your request. The error has been logged.';
        echo "<!doctype html><html lang='en'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Server Error</title><style>body{font-family:system-ui,-apple-system,sans-serif;background:#f1f5f9;margin:0;padding:40px 16px;color:#0f172a}.card{max-width:760px;margin:auto;background:#fff;border-radius:14px;padding:32px;box-shadow:0 10px 30px rgba(15,23,42,.08);text-align:center}a{display:inline-block;margin-top:16px;padding:10px 20px;background:#0f172a;color:#fff;text-decoration:none;border-radius:8px}</style></head><body><div class='card'><h1>500 — Unexpected Error</h1><p>{$msg}</p><a href='/dashboard'>Return to Dashboard</a></div></body></html>";
        exit;
    }
}
