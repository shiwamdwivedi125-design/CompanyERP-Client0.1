<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\ReportService;
use App\Support\Money;

final class DashboardController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $period = $r->str('period', 'this_year');
        [$from, $to] = $this->resolveDates($period, $r->str('from'), $r->str('to'));

        // Live P&L figures derived strictly from posted double-entry journal entries
        $pnl = ReportService::profitAndLoss($co, $from, $to);

        // Monthly P&L for this month KPI cards
        $mFrom = date('Y-m-01');
        $mTo = date('Y-m-t');
        $monthPnl = ReportService::profitAndLoss($co, $mFrom, $mTo);

        $receivables = (string) (Database::scalar(
            "SELECT COALESCE(SUM(outstanding_amount),0) FROM invoices WHERE company_id = ? AND status IN ('sent','partially_paid','overdue')",
            [$co]
        ) ?? '0');
        $payables = (string) (Database::scalar(
            "SELECT COALESCE(SUM(outstanding_amount),0) FROM purchases WHERE company_id = ? AND status IN ('posted','partially_paid','overdue')",
            [$co]
        ) ?? '0');
        $paidInvCount = (int) (Database::scalar("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND status = 'paid'", [$co]) ?? 0);
        $unpaidInvCount = (int) (Database::scalar("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND status IN ('sent','partially_paid','overdue')", [$co]) ?? 0);
        $overdueInvCount = (int) (Database::scalar("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND status = 'overdue'", [$co]) ?? 0);
        $pendingQuotCount = (int) (Database::scalar("SELECT COUNT(*) FROM quotations WHERE company_id = ? AND status IN ('draft','sent')", [$co]) ?? 0);
        $bankBalance = (string) (Database::scalar("SELECT COALESCE(SUM(current_balance),0) FROM bank_accounts WHERE company_id = ? AND is_active = 1", [$co]) ?? '0');

        // Build 6-month trend directly from posted journal_entry_lines
        $labels = [];
        $revSeries = [];
        $expSeries = [];
        $profitSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime("-{$i} months");
            $mf = date('Y-m-01', $ts);
            $mt = date('Y-m-t', $ts);
            $labels[] = date('M Y', $ts);
            $mp = ReportService::profitAndLoss($co, $mf, $mt);
            $rVal = (float) $mp['total_revenue'];
            $eVal = (float) $mp['total_expense'];
            $revSeries[] = $rVal;
            $expSeries[] = $eVal;
            $profitSeries[] = round($rVal - $eVal, 2);
        }

        // Payment status breakdown
        $statusRows = Database::select(
            "SELECT status, COUNT(*) AS cnt, COALESCE(SUM(grand_total),0) AS total FROM invoices WHERE company_id = ? GROUP BY status",
            [$co]
        );

        $recentInvoices = Database::select(
            "SELECT i.*, c.name AS customer_name, c.company_name
             FROM invoices i INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.company_id = ? ORDER BY i.id DESC LIMIT 6",
            [$co]
        );
        $recentPayments = Database::select(
            "SELECT p.*, c.name AS customer_name, v.name AS vendor_name
             FROM payments p
             LEFT JOIN customers c ON c.id = p.customer_id
             LEFT JOIN vendors v ON v.id = p.vendor_id
             WHERE p.company_id = ? ORDER BY p.id DESC LIMIT 6",
            [$co]
        );

        Response::view('dashboard/index', [
            'title'            => 'Financial Dashboard',
            'period'           => $period,
            'from'             => $from,
            'to'               => $to,
            'kpis'             => [
                'revenue'      => $pnl['total_revenue'],
                'expenses'     => $pnl['total_expense'],
                'net_profit'   => $pnl['net_profit'],
                'receivables'  => Money::norm($receivables),
                'payables'     => Money::norm($payables),
                'paid_inv'     => $paidInvCount,
                'unpaid_inv'   => $unpaidInvCount,
                'overdue_inv'  => $overdueInvCount,
                'pending_quot' => $pendingQuotCount,
                'bank_balance' => Money::norm($bankBalance),
                'month_income' => $monthPnl['total_revenue'],
                'month_exp'    => $monthPnl['total_expense'],
            ],
            'charts'           => [
                'labels'  => $labels,
                'revenue' => $revSeries,
                'expense' => $expSeries,
                'profit'  => $profitSeries,
                'status'  => $statusRows,
            ],
            'recentInvoices'   => $recentInvoices,
            'recentPayments'   => $recentPayments,
        ]);
    }

    public function globalSearch(Request $r): void
    {
        $co = current_company_id();
        $q = $r->str('q');
        if (strlen($q) < 2) {
            Response::json(['results' => []]);
        }
        $like = '%' . $q . '%';
        $results = [];

        foreach (Database::select("SELECT id, invoice_number AS title, grand_total, status FROM invoices WHERE company_id = ? AND invoice_number LIKE ? LIMIT 5", [$co, $like]) as $row) {
            $results[] = ['type' => 'Invoice', 'title' => $row['title'], 'meta' => money($row['grand_total']) . ' · ' . $row['status'], 'url' => '/invoices/' . $row['id']];
        }
        foreach (Database::select("SELECT id, name, company_name FROM customers WHERE company_id = ? AND (name LIKE ? OR company_name LIKE ? OR email LIKE ?) LIMIT 5", [$co, $like, $like, $like]) as $row) {
            $results[] = ['type' => 'Customer', 'title' => $row['name'], 'meta' => $row['company_name'] ?: 'Customer', 'url' => '/customers/' . $row['id']];
        }
        foreach (Database::select("SELECT id, name, company_name FROM vendors WHERE company_id = ? AND (name LIKE ? OR company_name LIKE ?) LIMIT 4", [$co, $like, $like]) as $row) {
            $results[] = ['type' => 'Vendor', 'title' => $row['name'], 'meta' => $row['company_name'] ?: 'Vendor', 'url' => '/vendors/' . $row['id']];
        }
        foreach (Database::select("SELECT id, payment_number AS title, amount, payment_method FROM payments WHERE company_id = ? AND (payment_number LIKE ? OR reference_number LIKE ? OR transaction_id LIKE ?) LIMIT 4", [$co, $like, $like, $like]) as $row) {
            $results[] = ['type' => 'Payment', 'title' => $row['title'], 'meta' => money($row['amount']) . ' · ' . $row['payment_method'], 'url' => '/payments/' . $row['id']];
        }
        Response::json(['results' => $results]);
    }

    public function switchCompany(Request $r): void
    {
        if (!Auth::hasRole('super_admin')) {
            Response::abort(403, 'Only Super Admin can switch companies.');
        }
        $cid = $r->int('company_id');
        if (Auth::switchCompany($cid)) {
            Response::back('success', 'Active company switched successfully.');
        }
        Response::back('danger', 'Unable to switch company.');
    }

    private function resolveDates(string $period, string $from, string $to): array
    {
        $today = date('Y-m-d');
        return match ($period) {
            'today'      => [$today, $today],
            'this_week'  => [date('Y-m-d', strtotime('monday this week')), $today],
            'this_month' => [date('Y-m-01'), date('Y-m-t')],
            'this_quarter' => [
                date('Y-m-01', strtotime(date('Y') . '-' . ((((int) ceil(date('n') / 3)) - 1) * 3 + 1) . '-01')),
                $today,
            ],
            'custom'     => [
                strtotime($from) ? $from : date('Y-01-01'),
                strtotime($to) ? $to : $today,
            ],
            default      => [date('Y-m-d', strtotime('-12 months')), $today],
        };
    }
}
