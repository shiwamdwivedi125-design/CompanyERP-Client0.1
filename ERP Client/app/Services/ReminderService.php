<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Mailer;

final class ReminderService
{
    /**
     * Automated payment reminder runner with strict duplicate prevention.
     * Rules: 7 days before due, 3 days before due, on due date, overdue.
     */
    public static function run(?int $companyId = null): array
    {
        $today = date('Y-m-d');
        $params = [];
        $sql = "SELECT i.*, c.name AS customer_name, c.email AS customer_email, co.name AS company_name, co.currency_symbol
                FROM invoices i
                INNER JOIN customers c ON c.id = i.customer_id
                INNER JOIN companies co ON co.id = i.company_id
                WHERE i.status IN ('sent','partially_paid','overdue')
                  AND i.outstanding_amount > 0";
        if ($companyId) {
            $sql .= ' AND i.company_id = ?';
            $params[] = $companyId;
        }
        $invoices = Database::select($sql, $params);
        $sent = 0;
        $skipped = 0;

        foreach ($invoices as $inv) {
            // Update overdue status automatically
            if ($inv['due_date'] < $today && $inv['status'] !== 'overdue') {
                Database::update('invoices', ['status' => 'overdue', 'updated_at' => Database::now()], 'id = ?', [(int) $inv['id']]);
            }

            $diffDays = (int) floor((strtotime($inv['due_date']) - strtotime($today)) / 86400);
            $type = null;
            if ($diffDays === 7) {
                $type = 'before_7_days';
            } elseif ($diffDays === 3) {
                $type = 'before_3_days';
            } elseif ($diffDays === 0) {
                $type = 'on_due_date';
            } elseif ($diffDays < 0 && (abs($diffDays) === 1 || abs($diffDays) % 7 === 0)) {
                $type = 'overdue_' . abs($diffDays) . 'd';
            }

            if (!$type) {
                continue;
            }

            $result = self::sendForInvoice($inv, $type, $today);
            if ($result['sent']) {
                $sent++;
            } else {
                $skipped++;
            }
        }

        return ['sent' => $sent, 'skipped' => $skipped, 'checked' => count($invoices)];
    }

    public static function sendForInvoice(array $inv, string $type = 'manual', ?string $schedDate = null): array
    {
        $date = $schedDate ?: date('Y-m-d');
        $key = $type === 'manual'
            ? "inv_{$inv['id']}_manual_" . date('Ymd_His') . '_' . random_int(100, 999)
            : "inv_{$inv['id']}_{$type}_{$date}";

        $exists = Database::scalar(
            'SELECT id FROM reminders WHERE company_id = ? AND reminder_key = ?',
            [(int) $inv['company_id'], $key]
        );
        if ($exists) {
            return ['sent' => false, 'reason' => 'duplicate'];
        }

        $to = (string) ($inv['customer_email'] ?? '');
        $subject = "Payment Reminder: Invoice {$inv['invoice_number']} ({$inv['company_name']})";
        $body = "<p>Dear " . e($inv['customer_name']) . ",</p>"
            . "<p>This is a friendly reminder regarding invoice <strong>" . e($inv['invoice_number']) . "</strong> due on <strong>" . e($inv['due_date']) . "</strong>.</p>"
            . "<p>Outstanding Amount: <strong>" . e($inv['currency_symbol'] ?? '₹') . number_format((float) $inv['outstanding_amount'], 2) . "</strong></p>"
            . "<p>Regards,<br>" . e($inv['company_name']) . "</p>";

        $mailRes = $to ? Mailer::send($to, $subject, $body) : ['sent' => false, 'note' => 'No customer email'];

        Database::insert('reminders', [
            'company_id'     => (int) $inv['company_id'],
            'invoice_id'     => (int) $inv['id'],
            'reminder_type'  => $type,
            'reminder_key'   => $key,
            'scheduled_date' => $date,
            'sent_to'        => $to ?: '—',
            'channel'        => 'email',
            'status'         => $mailRes['sent'] ? 'sent' : 'failed',
            'error_message'  => $mailRes['sent'] ? null : ($mailRes['note'] ?? ''),
            'sent_at'        => $mailRes['sent'] ? Database::now() : null,
            'created_at'     => Database::now(),
            'updated_at'     => Database::now(),
        ]);

        if ($type !== 'manual' && str_starts_with($type, 'overdue')) {
            NotificationService::notify(
                (int) $inv['company_id'],
                'payment_overdue',
                "Invoice {$inv['invoice_number']} Overdue",
                "Outstanding balance {$inv['outstanding_amount']} is overdue from {$inv['customer_name']}.",
                "/invoices/{$inv['id']}",
                'accountant'
            );
        }

        return ['sent' => (bool) $mailRes['sent'], 'note' => $mailRes['note'] ?? ''];
    }
}
