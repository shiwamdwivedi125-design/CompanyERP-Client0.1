<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Immutable financial & security audit log recorder.
 */
final class AuditLogger
{
    public static function log(
        string $event,
        ?string $auditableType = null,
        ?int $auditableId = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $sensitive = ['password', 'two_factor_secret', 'account_number_enc', 'smtp_password', 'api_secret'];
            $cleanOld = $oldValues ? self::redact($oldValues, $sensitive) : null;
            $cleanNew = $newValues ? self::redact($newValues, $sensitive) : null;

            Database::insert('audit_logs', [
                'company_id'     => Auth::id() ? Auth::companyId() : null,
                'user_id'        => Auth::id(),
                'event'          => $event,
                'auditable_type' => $auditableType,
                'auditable_id'   => $auditableId,
                'description'    => $description ? substr($description, 0, 500) : null,
                'old_values'     => $cleanOld ? json_encode($cleanOld, JSON_UNESCAPED_UNICODE) : null,
                'new_values'     => $cleanNew ? json_encode($cleanNew, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'     => $_SERVER['REMOTE_ADDR'] ?? 'cli',
                'user_agent'     => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli'), 0, 500),
                'created_at'     => Database::now(),
            ]);
        } catch (\Throwable $e) {
            Application::log('warning', 'Audit log write failed: ' . $e->getMessage());
        }
    }

    private static function redact(array $data, array $keys): array
    {
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string) $k), $keys, true)) {
                $data[$k] = '[REDACTED]';
            }
        }
        return $data;
    }
}
