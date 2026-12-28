<?php

declare(strict_types=1);

namespace App\Core;

/**
 * SMTP Email Client with STARTTLS / AUTH LOGIN + development mail log fallback.
 * Never claims SMTP delivery succeeded unless the SMTP server actually returned 250 OK.
 */
final class Mailer
{
    public static function send(
        string $to,
        string $subject,
        string $htmlBody,
        ?string $attachmentBytes = null,
        ?string $attachmentName = null
    ): array {
        $cfg = Application::config('mail', []);
        $mailer = (string) ($cfg['mailer'] ?? 'log');
        $fromAddr = (string) ($cfg['from_address'] ?? 'accounts@ledgercore.local');
        $fromName = (string) ($cfg['from_name'] ?? 'LedgerCore ERP');

        // Always record in dev log when mailer=log or host is blank
        if ($mailer !== 'smtp' || empty($cfg['host'])) {
            $dir = base_path('storage/logs');
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $entry = sprintf(
                "[%s] MAIL_LOG TO:%s | FROM:%s | SUBJECT:%s | ATTACHMENT:%s\n",
                date('Y-m-d H:i:s'),
                $to,
                $fromAddr,
                $subject,
                $attachmentName ?? 'none'
            );
            @file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
            return [
                'sent'   => true,
                'driver' => 'log',
                'note'   => 'SMTP not configured; email recorded in storage/logs/mail.log.',
            ];
        }

        // Real SMTP socket delivery
        $host = (string) $cfg['host'];
        $port = (int) ($cfg['port'] ?? 587);
        $encryption = strtolower((string) ($cfg['encryption'] ?? 'tls'));
        $target = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;

        $fp = @stream_socket_client($target, $errno, $errstr, 15);
        if (!$fp) {
            return ['sent' => false, 'driver' => 'smtp', 'note' => "SMTP connect failed: {$errstr}"];
        }

        try {
            self::expect($fp, 220);
            fwrite($fp, "EHLO localhost\r\n");
            self::expect($fp, 250);

            if ($encryption === 'tls') {
                fwrite($fp, "STARTTLS\r\n");
                self::expect($fp, 220);
                stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                fwrite($fp, "EHLO localhost\r\n");
                self::expect($fp, 250);
            }

            if (!empty($cfg['username'])) {
                fwrite($fp, "AUTH LOGIN\r\n");
                self::expect($fp, 334);
                fwrite($fp, base64_encode((string) $cfg['username']) . "\r\n");
                self::expect($fp, 334);
                fwrite($fp, base64_encode((string) $cfg['password']) . "\r\n");
                self::expect($fp, 235);
            }

            fwrite($fp, "MAIL FROM:<{$fromAddr}>\r\n");
            self::expect($fp, 250);
            fwrite($fp, "RCPT TO:<{$to}>\r\n");
            self::expect($fp, 250);
            fwrite($fp, "DATA\r\n");
            self::expect($fp, 354);

            $boundary = 'lc_' . bin2hex(random_bytes(8));
            $headers = "From: {$fromName} <{$fromAddr}>\r\n";
            $headers .= "To: <{$to}>\r\n";
            $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n\r\n";

            $body = "--{$boundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            $body .= $htmlBody . "\r\n";

            if ($attachmentBytes !== null && $attachmentName !== null) {
                $body .= "--{$boundary}\r\n";
                $body .= "Content-Type: application/pdf; name=\"{$attachmentName}\"\r\n";
                $body .= "Content-Transfer-Encoding: base64\r\n";
                $body .= "Content-Disposition: attachment; filename=\"{$attachmentName}\"\r\n\r\n";
                $body .= chunk_split(base64_encode($attachmentBytes)) . "\r\n";
            }

            $body .= "--{$boundary}--\r\n.\r\n";
            fwrite($fp, $headers . $body);
            self::expect($fp, 250);
            fwrite($fp, "QUIT\r\n");
            fclose($fp);

            return ['sent' => true, 'driver' => 'smtp', 'note' => 'Email delivered via SMTP.'];
        } catch (\Throwable $e) {
            @fclose($fp);
            return ['sent' => false, 'driver' => 'smtp', 'note' => $e->getMessage()];
        }
    }

    private static function expect($fp, int $code): void
    {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        if ((int) substr($response, 0, 3) !== $code) {
            throw new \RuntimeException("SMTP expected {$code}, got: " . trim($response));
        }
    }
}
