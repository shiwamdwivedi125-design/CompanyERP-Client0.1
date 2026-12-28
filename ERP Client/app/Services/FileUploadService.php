<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Application;
use App\Support\Security;
use RuntimeException;

/**
 * Secure file upload handler:
 * - Strict extension + MIME allowlist (blocks executables, PHP, JS, SVG)
 * - Size limit enforcement
 * - Randomized safe filenames stored outside public webroot
 */
final class FileUploadService
{
    private const ALLOWED = [
        'pdf'  => ['application/pdf'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    public static function store(array $file, string $folder = 'documents', bool $allowImagesOnly = false): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File upload failed with error code ' . (int) ($file['error'] ?? -1));
        }

        $maxMb = (int) Application::config('app.upload_max_mb', 10);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > ($maxMb * 1024 * 1024)) {
            throw new RuntimeException("File size must be between 1 byte and {$maxMb} MB.");
        }

        $origName = basename((string) ($file['name'] ?? 'file'));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // Double-extension defense (e.g. shell.php.jpg)
        if (preg_match('/\.(php|phtml|phar|exe|sh|bat|cmd|js|vbs|ps1|cgi|pl|py)\b/i', $origName)) {
            throw new RuntimeException('Upload blocked: potentially dangerous filename detected.');
        }

        $allowed = $allowImagesOnly
            ? array_intersect_key(self::ALLOWED, array_flip(['png', 'jpg', 'jpeg', 'webp']))
            : self::ALLOWED;

        if (!isset($allowed[$ext])) {
            throw new RuntimeException('Unsupported file type. Allowed: ' . implode(', ', array_keys($allowed)));
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);

        if (!in_array($mime, $allowed[$ext], true)) {
            throw new RuntimeException("File content type ({$mime}) does not match extension (.{$ext}).");
        }

        $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', $folder);
        $targetDir = base_path('storage/uploads/' . $safeFolder);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $safeName = Security::safeFilename($ext);
        $dest = $targetDir . DIRECTORY_SEPARATOR . $safeName;
        if (!move_uploaded_file($tmp, $dest)) {
            throw new RuntimeException('Failed to move uploaded file to secure storage.');
        }

        return [
            'original_name' => substr($origName, 0, 255),
            'stored_path'   => $safeFolder . '/' . $safeName,
            'mime_type'     => $mime,
            'file_size'     => $size,
        ];
    }

    public static function validatePath(string $storedPath): string
    {
        $base = realpath(base_path('storage/uploads'));
        $target = realpath(base_path('storage/uploads/' . ltrim($storedPath, '/\\')));
        if (!$base || !$target || !str_starts_with($target, $base)) {
            throw new RuntimeException('Invalid file path.');
        }
        return $target;
    }
}
