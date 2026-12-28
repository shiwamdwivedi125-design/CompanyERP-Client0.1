<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class AuditLogController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $event = $r->str('event');
        $where = ['(a.company_id = ? OR a.company_id IS NULL)'];
        $params = [$co];
        if ($event !== '') {
            $where[] = 'a.event LIKE ?';
            $params[] = "%{$event}%";
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT a.*, u.name AS user_name, u.email AS user_email
                 FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                 WHERE {$wSql} ORDER BY a.id DESC";
        $paged = Database::paginate($base, "SELECT COUNT(*) FROM audit_logs a WHERE {$wSql}", $params, $r->int('page', 1), 25);
        Response::view('audit_logs/index', ['title' => 'Audit Logs', 'paged' => $paged, 'event' => $event]);
    }
}
