<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Authentication, Multi-Company Context, RBAC Permission Enforcement & Login Rate Limiting.
 */
final class Auth
{
    private static ?array $cachedUser = null;
    private static ?array $cachedCompany = null;
    private static ?array $cachedRoles = null;
    private static ?array $cachedPermissions = null;
    private static ?int $overrideUserId = null;
    private static ?int $overrideCompanyId = null;

    public static function setTestContext(?int $userId, ?int $companyId): void
    {
        self::$overrideUserId = $userId;
        self::$overrideCompanyId = $companyId;
        self::clearCache();
    }

    public static function clearCache(): void
    {
        self::$cachedUser = null;
        self::$cachedCompany = null;
        self::$cachedRoles = null;
        self::$cachedPermissions = null;
    }

    public static function check(): bool
    {
        return self::id() !== null && self::user() !== null;
    }

    public static function id(): ?int
    {
        if (self::$overrideUserId !== null) {
            return self::$overrideUserId;
        }
        $id = Session::get('user_id');
        return $id ? (int) $id : null;
    }

    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }
        $id = self::id();
        if (!$id) {
            return null;
        }
        $user = Database::selectOne(
            'SELECT id, company_id, customer_id, name, email, phone, avatar_path, status,
                    must_change_password, two_factor_enabled, two_factor_secret, last_login_at, last_login_ip
             FROM users WHERE id = ? AND status = ?',
            [$id, 'active']
        );
        self::$cachedUser = $user;
        return $user;
    }

    public static function companyId(): int
    {
        if (self::$overrideCompanyId !== null) {
            return self::$overrideCompanyId;
        }
        $active = Session::get('active_company_id');
        if ($active) {
            return (int) $active;
        }
        $user = self::user();
        return (int) ($user['company_id'] ?? 1);
    }

    public static function switchCompany(int $companyId): bool
    {
        if (!self::hasRole('super_admin')) {
            return false;
        }
        $exists = Database::selectOne('SELECT id FROM companies WHERE id = ? AND is_active = 1', [$companyId]);
        if (!$exists) {
            return false;
        }
        Session::put('active_company_id', $companyId);
        self::$cachedCompany = null;
        return true;
    }

    public static function company(): ?array
    {
        if (self::$cachedCompany !== null && (int) self::$cachedCompany['id'] === self::companyId()) {
            return self::$cachedCompany;
        }
        $row = Database::selectOne('SELECT * FROM companies WHERE id = ?', [self::companyId()]);
        self::$cachedCompany = $row;
        return $row;
    }

    public static function roles(): array
    {
        if (self::$cachedRoles !== null) {
            return self::$cachedRoles;
        }
        $user = self::user();
        if (!$user) {
            return [];
        }
        $rows = Database::select(
            'SELECT r.slug, r.name FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ?',
            [(int) $user['id']]
        );
        self::$cachedRoles = array_column($rows, 'slug');
        return self::$cachedRoles;
    }

    public static function roleNames(): array
    {
        $user = self::user();
        if (!$user) {
            return [];
        }
        $rows = Database::select(
            'SELECT r.name FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?',
            [(int) $user['id']]
        );
        return array_column($rows, 'name');
    }

    public static function hasRole(string ...$slugs): bool
    {
        $userRoles = self::roles();
        foreach ($slugs as $slug) {
            if (in_array($slug, $userRoles, true)) {
                return true;
            }
        }
        return false;
    }

    public static function permissions(): array
    {
        if (self::$cachedPermissions !== null) {
            return self::$cachedPermissions;
        }
        $user = self::user();
        if (!$user) {
            return [];
        }
        if (self::hasRole('super_admin')) {
            self::$cachedPermissions = ['*'];
            return self::$cachedPermissions;
        }
        $rows = Database::select(
            'SELECT DISTINCT p.slug FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?',
            [(int) $user['id']]
        );
        self::$cachedPermissions = array_column($rows, 'slug');
        return self::$cachedPermissions;
    }

    public static function can(string $permission): bool
    {
        $perms = self::permissions();
        if (in_array('*', $perms, true)) {
            return true;
        }
        return in_array($permission, $perms, true);
    }

    public static function isCustomer(): bool
    {
        $roles = self::roles();
        return count($roles) === 1 && $roles[0] === 'customer';
    }

    public static function loginUser(array $user, string $ip = '127.0.0.1'): void
    {
        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        Session::put('active_company_id', (int) $user['company_id']);
        self::clearCache();
        Database::update(
            'users',
            ['last_login_at' => Database::now(), 'last_login_ip' => $ip],
            'id = ?',
            [(int) $user['id']]
        );
        AuditLogger::log('auth.login', 'users', (int) $user['id'], 'User signed in successfully.');
    }

    public static function logout(): void
    {
        $uid = self::id();
        if ($uid) {
            AuditLogger::log('auth.logout', 'users', $uid, 'User signed out.');
        }
        self::clearCache();
        Session::destroy();
    }

    public static function checkRateLimit(string $key, int $maxAttempts = 6, int $windowSeconds = 300): bool
    {
        $file = base_path('storage/cache/rl_' . sha1($key) . '.json');
        if (!is_file($file)) {
            return true;
        }
        $data = json_decode((string) file_get_contents($file), true) ?: [];
        $now = time();
        $attempts = array_filter($data['attempts'] ?? [], static fn ($t) => ($now - $t) < $windowSeconds);
        return count($attempts) < $maxAttempts;
    }

    public static function hitRateLimit(string $key, int $windowSeconds = 300): void
    {
        $dir = base_path('storage/cache');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $file = $dir . '/rl_' . sha1($key) . '.json';
        $data = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $now = time();
        $attempts = array_values(array_filter($data['attempts'] ?? [], static fn ($t) => ($now - $t) < $windowSeconds));
        $attempts[] = $now;
        file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
    }

    public static function clearRateLimit(string $key): void
    {
        $file = base_path('storage/cache/rl_' . sha1($key) . '.json');
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
