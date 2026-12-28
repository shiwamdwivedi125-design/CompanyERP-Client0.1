<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\ReminderService;

final class NotificationController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $user = Auth::user();
        $roles = Auth::roles() ?: ['__none__'];
        $ph = implode(',', array_fill(0, count($roles), '?'));
        $items = Database::select(
            "SELECT * FROM notifications WHERE company_id = ?
             AND (user_id = ? OR (user_id IS NULL AND (role_slug IS NULL OR role_slug IN ({$ph}))))
             ORDER BY id DESC LIMIT 100",
            array_merge([$co, (int) $user['id']], $roles)
        );
        $reminders = Database::select(
            "SELECT r.*, i.invoice_number, c.name AS customer_name
             FROM reminders r INNER JOIN invoices i ON i.id = r.invoice_id INNER JOIN customers c ON c.id = i.customer_id
             WHERE r.company_id = ? ORDER BY r.id DESC LIMIT 50",
            [$co]
        );
        Response::view('notifications/index', [
            'title'     => 'Notifications & Payment Reminders',
            'items'     => $items,
            'reminders' => $reminders,
        ]);
    }

    public function markRead(Request $r): void
    {
        $co = current_company_id();
        $id = $r->int('id');
        if ($id > 0) {
            Database::update('notifications', ['is_read' => 1, 'read_at' => Database::now()], 'id = ? AND company_id = ?', [$id, $co]);
        } else {
            Database::update('notifications', ['is_read' => 1, 'read_at' => Database::now()], 'company_id = ?', [$co]);
        }
        Response::redirect('/notifications', 'success', 'Notifications marked as read.');
    }

    public function runReminders(Request $r): void
    {
        $res = ReminderService::run(current_company_id());
        Response::redirect('/notifications', 'success', "Reminder engine finished: {$res['checked']} checked, {$res['sent']} sent, {$res['skipped']} skipped (duplicate guard active).");
    }
}
