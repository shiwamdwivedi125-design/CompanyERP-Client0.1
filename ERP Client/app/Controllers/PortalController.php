<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\PaymentGatewayService;
use App\Services\PdfService;

final class PortalController
{
    public function index(Request $r): void
    {
        $user = Auth::user();
        $custId = (int) ($user['customer_id'] ?? 0);
        $co = (int) ($user['company_id'] ?? 1);

        $invoices = $custId > 0 ? Database::select("SELECT * FROM invoices WHERE company_id = ? AND customer_id = ? AND status <> 'draft' ORDER BY id DESC", [$co, $custId]) : [];
        $quotations = $custId > 0 ? Database::select("SELECT * FROM quotations WHERE company_id = ? AND customer_id = ? ORDER BY id DESC", [$co, $custId]) : [];
        $payments = $custId > 0 ? Database::select("SELECT p.*, i.invoice_number FROM payments p LEFT JOIN invoices i ON i.id = p.invoice_id WHERE p.company_id = ? AND p.customer_id = ? ORDER BY p.id DESC", [$co, $custId]) : [];

        $outstanding = $custId > 0 ? (string) (Database::scalar("SELECT COALESCE(SUM(outstanding_amount),0) FROM invoices WHERE company_id = ? AND customer_id = ? AND status IN ('sent','partially_paid','overdue')", [$co, $custId]) ?? '0') : '0';
        $totalPaid = $custId > 0 ? (string) (Database::scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE company_id = ? AND customer_id = ? AND status = 'completed'", [$co, $custId]) ?? '0') : '0';

        Response::view('portal/index', [
            'title'       => 'Customer Portal',
            'invoices'    => $invoices,
            'quotations'  => $quotations,
            'payments'    => $payments,
            'outstanding' => $outstanding,
            'totalPaid'   => $totalPaid,
            'gateway'     => PaymentGatewayService::statusInfo(),
        ], 'portal');
    }

    public function downloadInvoice(Request $r): void
    {
        $user = Auth::user();
        $custId = (int) ($user['customer_id'] ?? 0);
        $co = (int) ($user['company_id'] ?? 1);
        $id = (int) $r->params['id'];
        $inv = Database::selectOne("SELECT * FROM invoices WHERE id = ? AND company_id = ? AND customer_id = ? AND status <> 'draft'", [$id, $co, $custId]);
        if (!$inv) {
            Response::abort(403, 'You can only download your own invoices.');
        }
        $customer = Database::selectOne('SELECT * FROM customers WHERE id = ?', [$custId]);
        $items = Database::select('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC', [$id]);
        $bytes = PdfService::documentPdf('Tax Invoice', current_company() ?? [], $customer ?? [], [
            'number' => $inv['invoice_number'], 'status' => $inv['status'],
            'date' => $inv['invoice_date'], 'due_date' => $inv['due_date'],
            'subtotal' => $inv['subtotal'], 'discount_amount' => $inv['discount_amount'],
            'taxable_amount' => $inv['taxable_amount'], 'tax_amount' => $inv['tax_amount'],
            'cgst_amount' => $inv['cgst_amount'], 'sgst_amount' => $inv['sgst_amount'],
            'igst_amount' => $inv['igst_amount'], 'grand_total' => $inv['grand_total'],
            'paid_amount' => $inv['paid_amount'], 'outstanding_amount' => $inv['outstanding_amount'],
        ], $items);
        Response::pdf($bytes, $inv['invoice_number'] . '.pdf');
    }
}
