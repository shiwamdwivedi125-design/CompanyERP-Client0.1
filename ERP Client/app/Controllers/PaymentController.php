<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\PaymentGatewayService;
use App\Services\PaymentService;
use App\Services\PdfService;

final class PaymentController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $q = $r->str('q');
        $type = $r->str('type');
        $where = ['p.company_id = ?'];
        $params = [$co];
        if ($q !== '') {
            $where[] = '(p.payment_number LIKE ? OR p.reference_number LIKE ? OR p.transaction_id LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like);
        }
        if ($type !== '') {
            $where[] = 'p.payment_type = ?';
            $params[] = $type;
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT p.*, c.name AS customer_name, v.name AS vendor_name, i.invoice_number, po.purchase_number, b.account_name AS bank_name
                 FROM payments p
                 LEFT JOIN customers c ON c.id = p.customer_id
                 LEFT JOIN vendors v ON v.id = p.vendor_id
                 LEFT JOIN invoices i ON i.id = p.invoice_id
                 LEFT JOIN purchases po ON po.id = p.purchase_id
                 LEFT JOIN bank_accounts b ON b.id = p.bank_account_id
                 WHERE {$wSql} ORDER BY p.id DESC";
        $paged = Database::paginate($base, "SELECT COUNT(*) FROM payments p WHERE {$wSql}", $params, $r->int('page', 1), 15);
        Response::view('payments/index', [
            'title'   => 'Payments',
            'paged'   => $paged,
            'filters' => ['q' => $q, 'type' => $type],
            'gateway' => PaymentGatewayService::statusInfo(),
        ]);
    }

    public function create(Request $r): void
    {
        $co = current_company_id();
        Response::view('payments/form', [
            'title'     => 'Record Payment',
            'type'      => $r->str('type', 'customer'),
            'customers' => Database::select("SELECT id, name, company_name FROM customers WHERE company_id = ? ORDER BY name ASC", [$co]),
            'vendors'   => Database::select("SELECT id, name, company_name FROM vendors WHERE company_id = ? ORDER BY name ASC", [$co]),
            'invoices'  => Database::select("SELECT id, invoice_number, customer_id, outstanding_amount FROM invoices WHERE company_id = ? AND status IN ('sent','partially_paid','overdue') AND outstanding_amount > 0 ORDER BY id DESC", [$co]),
            'purchases' => Database::select("SELECT id, purchase_number, vendor_id, outstanding_amount FROM purchases WHERE company_id = ? AND status IN ('posted','partially_paid','overdue') AND outstanding_amount > 0 ORDER BY id DESC", [$co]),
            'banks'     => Database::select("SELECT id, account_name, bank_name, account_last4 FROM bank_accounts WHERE company_id = ? AND is_active = 1", [$co]),
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            if ($r->str('payment_type') === 'vendor') {
                $id = PaymentService::recordVendorPayment($co, $r->all());
            } else {
                $id = PaymentService::recordCustomerPayment($co, $r->all());
            }
            Response::redirect("/payments/{$id}", 'success', 'Payment recorded and posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/payments/create', 'danger', $e->getMessage());
        }
    }

    public function show(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $pay = Database::selectOne(
            "SELECT p.*, c.name AS customer_name, c.email AS customer_email, c.company_name AS customer_company,
                    v.name AS vendor_name, v.company_name AS vendor_company, i.invoice_number, po.purchase_number,
                    b.account_name AS bank_name, b.account_last4
             FROM payments p
             LEFT JOIN customers c ON c.id = p.customer_id
             LEFT JOIN vendors v ON v.id = p.vendor_id
             LEFT JOIN invoices i ON i.id = p.invoice_id
             LEFT JOIN purchases po ON po.id = p.purchase_id
             LEFT JOIN bank_accounts b ON b.id = p.bank_account_id
             WHERE p.id = ? AND p.company_id = ?",
            [$id, $co]
        );
        if (!$pay) {
            Response::abort(404);
        }
        Response::view('payments/show', ['title' => $pay['payment_number'], 'pay' => $pay]);
    }

    public function receipt(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $pay = Database::selectOne(
            "SELECT p.*, c.name AS customer_name, c.company_name, c.email, v.name AS vendor_name, i.invoice_number, po.purchase_number
             FROM payments p
             LEFT JOIN customers c ON c.id = p.customer_id
             LEFT JOIN vendors v ON v.id = p.vendor_id
             LEFT JOIN invoices i ON i.id = p.invoice_id
             LEFT JOIN purchases po ON po.id = p.purchase_id
             WHERE p.id = ? AND p.company_id = ?",
            [$id, $co]
        );
        if (!$pay) {
            Response::abort(404);
        }
        $party = [
            'name' => $pay['payment_type'] === 'customer' ? $pay['customer_name'] : $pay['vendor_name'],
            'company_name' => $pay['company_name'] ?? '',
            'email' => $pay['email'] ?? '',
        ];
        $docLabel = $pay['invoice_number'] ? "Against Invoice {$pay['invoice_number']}" : ($pay['purchase_number'] ? "Against Purchase {$pay['purchase_number']}" : 'On Account Payment');
        $bytes = PdfService::documentPdf('Payment Receipt', current_company() ?? [], $party, [
            'number' => $pay['payment_number'], 'status' => $pay['status'],
            'date' => $pay['payment_date'],
            'subtotal' => $pay['amount'], 'discount_amount' => 0,
            'taxable_amount' => $pay['amount'], 'tax_amount' => 0, 'grand_total' => $pay['amount'],
            'notes' => "Method: " . strtoupper(str_replace('_', ' ', (string) $pay['payment_method'])) . "\nRef: " . ($pay['reference_number'] ?: 'N/A') . "\nTxn ID: " . ($pay['transaction_id'] ?: 'N/A'),
        ], [[
            'description' => $docLabel, 'quantity' => 1, 'unit_price' => $pay['amount'],
            'tax_rate' => 0, 'tax_amount' => 0, 'line_total' => $pay['amount'],
        ]]);
        Response::pdf($bytes, 'Receipt_' . $pay['payment_number'] . '.pdf', $r->input('inline') === '1');
    }

    public function refund(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            PaymentService::refund($co, $id, $r->str('reason', 'Refund issued'));
            Response::redirect("/payments/{$id}", 'success', 'Payment refunded and accounting entry reversed.');
        } catch (\Throwable $e) {
            Response::redirect("/payments/{$id}", 'danger', $e->getMessage());
        }
    }
}
