<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class NumberingService
{
    public static function next(int $companyId, string $table, string $column, string $prefix, string $settingKey = ''): string
    {
        if ($settingKey !== '') {
            $custom = Database::scalar(
                'SELECT setting_value FROM company_settings WHERE company_id = ? AND setting_key = ?',
                [$companyId, $settingKey]
            );
            if ($custom) {
                $prefix = (string) $custom;
            }
        }

        $year = date('Y');
        $pattern = "{$prefix}-{$year}-%";
        $last = Database::scalar(
            "SELECT {$column} FROM {$table} WHERE company_id = ? AND {$column} LIKE ? ORDER BY id DESC",
            [$companyId, $pattern]
        );

        $seq = 1;
        if (is_string($last) && preg_match('/(\d+)$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $year, $seq);
    }

    public static function nextSimple(int $companyId, string $table, string $column, string $prefix): string
    {
        $count = (int) (Database::scalar("SELECT COUNT(*) FROM {$table} WHERE company_id = ?", [$companyId]) ?? 0);
        $seq = $count + 1;
        do {
            $candidate = sprintf('%s-%04d', $prefix, $seq);
            $exists = Database::scalar(
                "SELECT id FROM {$table} WHERE company_id = ? AND {$column} = ?",
                [$companyId, $candidate]
            );
            $seq++;
        } while ($exists);
        return $candidate;
    }
}
