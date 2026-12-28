<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\ReportService;

/**
 * RESTful JSON API v1 (/api/v1/*)
 */
final class ApiController
{
    private function guard(?string $perm = null): int
    {
        if (!Auth::check()) {
            Response::json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if ($perm && !Auth::can($perm)) {
            Response::json(['success' => false, 'message' => "Forbidden: requires {$perm}"], 403);
        }
        return current_company_id();
    }

    public function health(Request $r): void
    {
        Response::json([
            'status'      => 'ok',
            'application' => config('app.name'),
            'db_driver'   => Database::driver(),
            'php_version' => PHP_VERSION,
            'timestamp'   => date('c'),
        ]);
    }

    public function dashboard(Request $r): void
    {
        $co = $this->guard('dashboard.view');
        $pnl = ReportService::profitAndLoss($co, date('Y-01-01'), date('Y-m-d'));
        $bs = ReportService::balanceSheet($co, date('Y-m-d'));
        Response::json(['success' => true, 'data' => ['profit_loss' => $pnl, 'balance_sheet' => $bs]]);
    }

    public function customers(Request $r): void
    {
        $co = $this->guard('customers.view');
        $rows = Database::select('SELECT * FROM customers WHERE company_id = ? ORDER BY id DESC', [$co]);
        Response::json(['success' => true, 'data' => $rows]);
    }

    public function invoices(Request $r): void
    {
        $co = $this->guard('invoices.view');
        $rows = Database::select('SELECT i.*, c.name AS customer_name FROM invoices i INNER JOIN customers c ON c.id = i.customer_id WHERE i.company_id = ? ORDER BY i.id DESC', [$co]);
        Response::json(['success' => true, 'data' => $rows]);
    }

    public function storeInvoice(Request $r): void
    {
        $co = $this->guard('invoices.create');
        try {
            $id = InvoiceService::create($co, $r->all(), (array) $r->input('items', []), !empty($r->input('post_now')));
            $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ?', [$id]);
            Response::json(['success' => true, 'data' => $inv], 201);
        } catch (\Throwable $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storePayment(Request $r): void
    {
        $co = $this->guard('payments.manage');
        try {
            $id = PaymentService::recordCustomerPayment($co, $r->all());
            Response::json(['success' => true, 'payment_id' => $id], 201);
        } catch (\Throwable $e) {
            Response::json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function trialBalance(Request $r): void
    {
        $co = $this->guard('reports.view');
        Response::json(['success' => true, 'data' => ReportService::trialBalance($co, $r->str('as_of', date('Y-m-d')))]);
    }

    public function profitLoss(Request $r): void
    {
        $co = $this->guard('reports.view');
        Response::json(['success' => true, 'data' => ReportService::profitAndLoss($co, $r->str('from', date('Y-01-01')), $r->str('to', date('Y-m-d')))]);
    }

    public function balanceSheet(Request $r): void
    {
        $co = $this->guard('reports.view');
        Response::json(['success' => true, 'data' => ReportService::balanceSheet($co, $r->str('as_of', date('Y-m-d')))]);
    }
}
