<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Encryption, masking, and safe identifier utilities for sensitive ERP data.
 */
final class Security
{
    public static function key(): string
    {
        $raw = (string) config('app.key', 'ledgercore-fallback-dev-key-change-me');
        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded !== false) {
                return hash('sha256', $decoded, true);
            }
        }
        return hash('sha256', $raw, true);
    }

    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return null;
        }
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new RuntimeException('Failed to encrypt sensitive value.');
        }
        $mac = hash_hmac('sha256', $iv . $cipher, self::key(), true);
        return base64_encode($iv . $mac . $cipher);
    }

    public static function decrypt(?string $encoded): ?string
    {
        if ($encoded === null || $encoded === '') {
            return null;
        }
        $data = base64_decode($encoded, true);
        if ($data === false || strlen($data) < 49) {
            return null;
        }
        $iv = substr($data, 0, 16);
        $mac = substr($data, 16, 32);
        $cipher = substr($data, 48);
        $calc = hash_hmac('sha256', $iv . $cipher, self::key(), true);
        if (!hash_equals($mac, $calc)) {
            return null;
        }
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', self::key(), OPENSSL_RAW_DATA, $iv);
        return $plain === false ? null : $plain;
    }

    public static function maskAccount(?string $last4, string $prefix = 'XXXX XXXX '): string
    {
        if ($last4 === null || $last4 === '') {
            return 'Not Provided';
        }
        return $prefix . substr($last4, -4);
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function safeFilename(string $extension): string
    {
        $ext = preg_replace('/[^a-z0-9]/', '', strtolower($extension));
        return date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . ($ext ? '.' . $ext : '');
    }
}
