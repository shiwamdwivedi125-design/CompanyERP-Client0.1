<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function view(string $template, array $data = [], string $layout = 'app', int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        echo View::render($template, $data, $layout);
        Session::clearOld();
        exit;
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $to, ?string $flashType = null, ?string $flashMessage = null): never
    {
        if ($flashType && $flashMessage) {
            Session::flash($flashType, $flashMessage);
        }
        header('Location: ' . $to, true, 302);
        exit;
    }

    public static function back(?string $flashType = null, ?string $flashMessage = null): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '/dashboard';
        $path = parse_url($ref, PHP_URL_PATH) ?: '/dashboard';
        $query = parse_url($ref, PHP_URL_QUERY);
        self::redirect($path . ($query ? '?' . $query : ''), $flashType, $flashMessage);
    }

    public static function download(string $content, string $filename, string $contentType, bool $inline = false): never
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"');
        header('Content-Length: ' . strlen($content));
        header('X-Content-Type-Options: nosniff');
        echo $content;
        exit;
    }

    public static function pdf(string $pdfBytes, string $filename, bool $inline = false): never
    {
        self::download($pdfBytes, $filename, 'application/pdf', $inline);
    }

    public static function csv(string $csvContent, string $filename): never
    {
        self::download("\xEF\xBB\xBF" . $csvContent, $filename, 'text/csv; charset=utf-8', false);
    }

    public static function abort(int $status, string $message = ''): never
    {
        http_response_code($status);
        $titles = [
            403 => '403 — Access Forbidden',
            404 => '404 — Page Not Found',
            419 => '419 — Session Expired',
            422 => '422 — Validation Failed',
            429 => '429 — Too Many Requests',
        ];
        $title = $titles[$status] ?? "{$status} — Error";
        if (str_starts_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/api/')) {
            self::json(['success' => false, 'message' => $message ?: $title], $status);
        }
        header('Content-Type: text/html; charset=utf-8');
        $body = e($message ?: 'You do not have permission or the requested resource does not exist.');
        echo "<!doctype html><html lang='en'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>{$title}</title><style>body{font-family:system-ui,-apple-system,sans-serif;background:#f1f5f9;margin:0;padding:60px 16px;color:#0f172a}.box{max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:36px;box-shadow:0 10px 30px rgba(15,23,42,.08);text-align:center}h1{font-size:24px;margin:0 0 12px}p{color:#475569;line-height:1.6}a{display:inline-block;margin-top:20px;padding:10px 22px;background:#1e293b;color:#fff;text-decoration:none;border-radius:8px;font-weight:600}</style></head><body><div class='box'><h1>{$title}</h1><p>{$body}</p><a href='/dashboard'>Back to Dashboard</a></div></body></html>";
        exit;
    }
}
