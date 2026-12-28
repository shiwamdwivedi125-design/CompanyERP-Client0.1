<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class NotificationService
{
    public static function notify(
        int $companyId,
        string $type,
        string $title,
        string $message,
        ?string $linkUrl = null,
        ?string $roleSlug = null,
        ?int $userId = null
    ): int {
        return Database::insert('notifications', [
            'company_id' => $companyId,
            'user_id'    => $userId,
            'role_slug'  => $roleSlug,
            'type'       => $type,
            'title'      => substr($title, 0, 200),
            'message'    => substr($message, 0, 1000),
            'link_url'   => $linkUrl,
            'is_read'    => 0,
            'created_at' => Database::now(),
            'updated_at' => Database::now(),
        ]);
    }

    public static function unreadCount(int $companyId, int $userId, array $roles): int
    {
        if (empty($roles)) {
            $roles = ['__none__'];
        }
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $sql = "SELECT COUNT(*) FROM notifications
                WHERE company_id = ? AND is_read = 0
                  AND (user_id = ? OR (user_id IS NULL AND (role_slug IS NULL OR role_slug IN ({$placeholders}))))";
        return (int) (Database::scalar($sql, array_merge([$companyId, $userId], $roles)) ?? 0);
    }

    public static function recent(int $companyId, int $userId, array $roles, int $limit = 10): array
    {
        if (empty($roles)) {
            $roles = ['__none__'];
        }
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $sql = "SELECT * FROM notifications
                WHERE company_id = ?
                  AND (user_id = ? OR (user_id IS NULL AND (role_slug IS NULL OR role_slug IN ({$placeholders}))))
                ORDER BY id DESC LIMIT {$limit}";
        return Database::select($sql, array_merge([$companyId, $userId], $roles));
    }
}
