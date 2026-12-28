<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

abstract class BaseModel
{
    protected static string $table = '';
    protected static bool $companyScoped = true;

    public static function find(int $id, ?int $companyId = null): ?array
    {
        if (static::$companyScoped) {
            $co = $companyId ?? current_company_id();
            return Database::selectOne('SELECT * FROM ' . static::$table . ' WHERE id = ? AND company_id = ?', [$id, $co]);
        }
        return Database::selectOne('SELECT * FROM ' . static::$table . ' WHERE id = ?', [$id]);
    }

    public static function all(?int $companyId = null, string $orderBy = 'id DESC'): array
    {
        if (static::$companyScoped) {
            $co = $companyId ?? current_company_id();
            return Database::select('SELECT * FROM ' . static::$table . " WHERE company_id = ? ORDER BY {$orderBy}", [$co]);
        }
        return Database::select('SELECT * FROM ' . static::$table . " ORDER BY {$orderBy}");
    }
}
