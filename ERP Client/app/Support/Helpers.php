<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Auth;
use App\Core\Session;
use App\Support\Money;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
            return $default;
        }
        return $val;
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = defined('ERP_ROOT') ? ERP_ROOT : dirname(__DIR__, 2);
        return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($path, '/\\'));
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Application::config($key, $default);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('money')) {
    function money(mixed $amount, ?string $symbol = null): string
    {
        $sym = $symbol ?? (current_company()['currency_symbol'] ?? '₹');
        return Money::format($amount, $sym);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('current_company_id')) {
    function current_company_id(): int
    {
        return Auth::companyId();
    }
}

if (!function_exists('current_company')) {
    function current_company(): ?array
    {
        return Auth::company();
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return Auth::hasRole(...$roles);
    }
}

if (!function_exists('flash')) {
    function flash(string $type, ?string $message = null): mixed
    {
        if ($message !== null) {
            Session::flash($type, $message);
            return null;
        }
        return Session::getFlash($type);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::peekFlash('_old') ?? [];
        return $old[$key] ?? $default;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $clean = '/' . ltrim($path, '/');
        return $clean === '/' ? '/' : $clean;
    }
}

if (!function_exists('active_nav')) {
    function active_nav(string $prefix): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($prefix === '/dashboard' && ($uri === '/' || $uri === '/dashboard')) {
            return 'active';
        }
        return ($uri === $prefix || str_starts_with($uri, rtrim($prefix, '/') . '/')) ? 'active' : '';
    }
}

if (!function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $s = strtolower(trim($status));
        $map = [
            'paid'       => 'badge-success',
            'completed'  => 'badge-success',
            'approved'   => 'badge-success',
            'accepted'   => 'badge-success',
            'posted'     => 'badge-primary',
            'active'     => 'badge-success',
            'open'       => 'badge-success',
            'sent'       => 'badge-info',
            'converted'  => 'badge-purple',
            'partially_paid' => 'badge-warning',
            'partial'    => 'badge-warning',
            'pending'    => 'badge-warning',
            'draft'      => 'badge-secondary',
            'overdue'    => 'badge-danger',
            'rejected'   => 'badge-danger',
            'failed'     => 'badge-danger',
            'cancelled'  => 'badge-danger',
            'reversed'   => 'badge-dark',
            'refunded'   => 'badge-warning',
            'expired'    => 'badge-secondary',
            'closed'     => 'badge-dark',
            'inactive'   => 'badge-secondary',
            'archived'   => 'badge-secondary',
        ];
        $cls = $map[$s] ?? 'badge-secondary';
        $label = ucwords(str_replace('_', ' ', $s));
        return '<span class="badge ' . $cls . '">' . e($label) . '</span>';
    }
}

if (!function_exists('fmt_date')) {
    function fmt_date(?string $date): string
    {
        if (!$date) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts ? date('d M Y', $ts) : e($date);
    }
}

if (!function_exists('str_slug')) {
    function str_slug(string $value): string
    {
        $s = strtolower(trim($value));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim((string) $s, '-');
    }
}
