<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly array $query;
    public readonly array $body;
    public readonly array $files;
    public array $params = [];

    public function __construct()
    {
        $rawMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $override = strtoupper((string) ($_POST['_method'] ?? ''));
        $this->method = ($rawMethod === 'POST' && in_array($override, ['PUT', 'PATCH', 'DELETE'], true))
            ? $override
            : $rawMethod;

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $parsed = parse_url($uri, PHP_URL_PATH) ?: '/';
        $this->path = $parsed !== '/' ? rtrim($parsed, '/') : '/';

        $this->query = $_GET;
        $this->files = $_FILES;

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = $raw ? json_decode($raw, true) : [];
            $this->body = is_array($decoded) ? $decoded : [];
        } else {
            $this->body = $_POST;
        }
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function str(string $key, string $default = ''): string
    {
        return trim((string) $this->input($key, $default));
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->input($key, $default);
    }

    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $f;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$key] ?? null;
    }

    public function expectsJson(): bool
    {
        return str_starts_with($this->path, '/api/')
            || str_contains($this->header('Accept') ?? '', 'application/json')
            || str_contains($this->header('X-Requested-With') ?? '', 'XMLHttpRequest');
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    }
}
