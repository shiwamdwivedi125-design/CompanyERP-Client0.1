<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Secure session management with HttpOnly, SameSite=Lax, and CSRF protection.
 */
final class Session
{
    public static function start(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $savePath = base_path('storage/sessions');
        if (!is_dir($savePath)) {
            mkdir($savePath, 0775, true);
        }
        session_save_path($savePath);

        $lifetime = (int) Application::config('app.session_lifetime', 120) * 60;
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('LEDGERCORE_SESSID');
        session_start();

        // Inactivity timeout
        $last = $_SESSION['_last_activity'] ?? time();
        if (time() - $last > $lifetime) {
            session_unset();
            session_destroy();
            session_start();
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
    }

    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (!$token) {
            return false;
        }
        return hash_equals(self::csrfToken(), $token);
    }

    public static function flash(string $key, mixed $value): void
    {
        self::start();
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        self::start();
        $val = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function peekFlash(string $key): mixed
    {
        self::start();
        return $_SESSION['_flash'][$key] ?? null;
    }

    public static function clearOld(): void
    {
        self::start();
        unset($_SESSION['_flash']['_old']);
    }
}
