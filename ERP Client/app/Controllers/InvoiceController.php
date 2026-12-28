<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\PdfService;
use App\Services\ReminderService;

final class InvoiceController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $q = $r->str('q');
        $status = $r->str('status');
        $custId = $r->int('customer_id');
        $from = $r->str('from');
        $to = $r->str('to');

        $where = ['i.company_id = ?'];
        $params = [$co];
        if ($q !== '') {
            $where[] = '(i.invoice_number LIKE ? OR c.name LIKE ? OR c.company_name LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'i.status = ?';
            $params[] = $status;
        }
        if ($custId > 0) {
            $where[] = 'i.customer_id = ?';
            $params[] = $custId;
        }
        if ($from !== '') {
            $where[] = 'i.invoice_date >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $where[] = 'i.invoice_date <= ?';
            $params[] = $to;
        }

        $wSql = implode(' AND ', $where);
        $base = "SELECT i.*, c.name AS customer_name, c.company_name
                 FROM invoices i INNER JOIN customers c ON c.id = i.customer_id
                 WHERE {$wSql} ORDER BY i.id DESC";
        $cnt = "SELECT COUNT(*) FROM invoices i INNER JOIN customers c ON c.id = i.customer_id WHERE {$wSql}";
        $paged = Database::paginate($base, $cnt, $params, $r->int('page', 1), 15);
        $customers = Database::select("SELECT id, name, company_name FROM customers WHERE company_id = ? ORDER BY name ASC", [$co]);

        Response::view('invoices/index', [
            'title'     => 'Invoices',
            'paged'     => $paged,
            'customers' => $customers,
            'filters'   => compact('q', 'status', 'custId', 'from', 'to'),
        ]);
    }

    public function create(Request $r): void
    {
        $co = current_company_id();
        Response::view('invoices/form', [
            'title'     => 'Create Invoice',
            'invoice'   => null,
            'items'     => [],
            'customers' => Database::select("SELECT * FROM customers WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$co]),
            'products'  => Database::select("SELECT * FROM products_services WHERE company_id = ? AND is_active = 1 ORDER BY name ASC", [$co]),
            'taxRates'  => Database::select("SELECT * FROM tax_rates WHERE company_id = ? AND is_active = 1 ORDER BY rate ASC", [$co]),
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            $items = $this->extractItems($r);
            $postNow = $r->input('action') === 'post';
            $id = InvoiceService::create($co, $r->all(), $items, $postNow);
            Response::redirect("/invoices/{$id}", 'success', $postNow ? 'Invoice created and posted to General Ledger.' : 'Draft invoice saved.');
        } catch (\Throwable $e) {
            Response::redirect('/invoices/create', 'danger', $e->getMessage());
        }
    }

    public function edit(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$inv) {
            Response::abort(404);
        }
        if ($inv['status'] !== 'draft') {
            Response::redirect("/invoices/{$id}", 'warning', 'Only draft invoices can be edited. Use Credit Notes or Cancellation for posted invoices.');
        }
        $items = Database::select('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC', [$id]);
        Response::view('invoices/form', [
            'title'     => 'Edit Draft ' . $inv['invoice_number'],
            'invoice'   => $inv,
            'items'     => $items,
            'customers' => Database::select("SELECT * FROM customers WHERE company_id = ? ORDER BY name ASC", [$co]),
            'products'  => Database::select("SELECT * FROM products_services WHERE company_id = ? AND is_active = 1 ORDER BY name ASC", [$co]),
            'taxRates'  => Database::select("SELECT * FROM tax_rates WHERE company_id = ? AND is_active = 1 ORDER BY rate ASC", [$co]),
        ]);
    }

    public function update(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            InvoiceService::updateDraft($co, $id, $r->all(), $this->extractItems($r));
            if ($r->input('action') === 'post') {
                InvoiceService::post($co, $id);
                Response::redirect("/invoices/{$id}", 'success', 'Invoice updated and posted to General Ledger.');
            }
            Response::redirect("/invoices/{$id}", 'success', 'Draft invoice updated.');
        } catch (\Throwable $e) {
            Response::redirect("/invoices/{$id}/edit", 'danger', $e->getMessage());
        }
    }

    public function show(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $inv = Database::selectOne(
            "SELECT i.*, c.name AS customer_name, c.company_name, c.email AS customer_email, c.phone AS customer_phone,
                    c.address_line1, c.city, c.state, c.postal_code, c.gstin
             FROM invoices i INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.id = ? AND i.company_id = ?",
            [$id, $co]
        );
        if (!$inv) {
            Response::abort(404);
        }
        $items = Database::select('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC', [$id]);
        $payments = Database::select('SELECT * FROM payments WHERE company_id = ? AND invoice_id = ? ORDER BY id DESC', [$co, $id]);
        $creditNotes = Database::select('SELECT * FROM credit_notes WHERE company_id = ? AND invoice_id = ? ORDER BY id DESC', [$co, $id]);
        $banks = Database::select('SELECT id, account_name, bank_name, account_last4 FROM bank_accounts WHERE company_id = ? AND is_active = 1', [$co]);
        $attachments = Database::select("SELECT * FROM attachments WHERE company_id = ? AND attachable_type = 'invoice' AND attachable_id = ?", [$co, $id]);

        Response::view('invoices/show', [
            'title'       => $inv['invoice_number'],
            'inv'         => $inv,
            'items'       => $items,
            'payments'    => $payments,
            'creditNotes' => $creditNotes,
            'banks'       => $banks,
            'attachments' => $attachments,
        ]);
    }

    public function post(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            InvoiceService::post($co, $id);
            Response::redirect("/invoices/{$id}", 'success', 'Invoice posted to General Ledger successfully!');
        } catch (\Throwable $e) {
            Response::redirect("/invoices/{$id}", 'danger', $e->getMessage());
        }
    }

    public function duplicate(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $newId = InvoiceService::duplicate($co, $id);
            Response::redirect("/invoices/{$newId}/edit", 'success', 'Invoice duplicated as a new draft.');
        } catch (\Throwable $e) {
            Response::redirect("/invoices/{$id}", 'danger', $e->getMessage());
        }
    }

    public function cancel(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            InvoiceService::cancel($co, $id, $r->str('reason', 'Cancelled by authorized user'));
            Response::redirect("/invoices/{$id}", 'success', 'Invoice cancelled and journal entry reversed.');
        } catch (\Throwable $e) {
            Response::redirect("/invoices/{$id}", 'danger', $e->getMessage());
        }
    }

    public function recordPayment(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $data = $r->all();
            $data['invoice_id'] = $id;
            PaymentService::recordCustomerPayment($co, $data);
            Response::redirect("/invoices/{$id}", 'success', 'Payment recorded and invoice balance updated.');
        } catch (\Throwable $e) {
            Response::redirect("/invoices/{$id}", 'danger', $e->getMessage());
        }
    }

    public function pdf(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $inv = Database::selectOne('SELECT * FROM invoices WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$inv) {
            Response::abort(404);
        }
        $customer = Database::selectOne('SELECT * FROM customers WHERE id = ?', [(int) $inv['customer_id']]);
        $items = Database::select('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC', [$id]);
        $bytes = PdfService::documentPdf('Tax Invoice', current_company() ?? [], $customer ?? [], [
            'number' => $inv['invoice_number'], 'status' => $inv['status'],
            'date' => $inv['invoice_date'], 'due_date' => $inv['due_date'], 'due_label' => 'Due Date',
            'place_of_supply' => $inv['place_of_supply'],
            'subtotal' => $inv['subtotal'], 'discount_amount' => $inv['discount_amount'],
            'taxable_amount' => $inv['taxable_amount'], 'tax_amount' => $inv['tax_amount'],
            'cgst_amount' => $inv['cgst_amount'], 'sgst_amount' => $inv['sgst_amount'],
            'igst_amount' => $inv['igst_amount'], 'grand_total' => $inv['grand_total'],
            'paid_amount' => $inv['paid_amount'], 'outstanding_amount' => $inv['outstanding_amount'],
            'notes' => $inv['notes'], 'terms' => $inv['terms'],
        ], $items);
        Response::pdf($bytes, $inv['invoice_number'] . '.pdf', $r->input('inline') === '1');
    }

    public function email(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $inv = Database::selectOne(
            "SELECT i.*, c.name AS customer_name, c.email AS customer_email, co.name AS company_name, co.currency_symbol
             FROM invoices i INNER JOIN customers c ON c.id = i.customer_id INNER JOIN companies co ON co.id = i.company_id
             WHERE i.id = ? AND i.company_id = ?",
            [$id, $co]
        );
        if (!$inv || empty($inv['customer_email'])) {
            Response::redirect("/invoices/{$id}", 'danger', 'Customer email address is missing.');
        }
        $items = Database::select('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC', [$id]);
        $pdf = PdfService::documentPdf('Tax Invoice', current_company() ?? [], ['name' => $inv['customer_name'], 'email' => $inv['customer_email']], [
            'number' => $inv['invoice_number'], 'status' => $inv['status'],
            'date' => $inv['invoice_date'], 'due_date' => $inv['due_date'],
            'subtotal' => $inv['subtotal'], 'discount_amount' => $inv['discount_amount'],
            'taxable_amount' => $inv['taxable_amount'], 'tax_amount' => $inv['tax_amount'],
            'cgst_amount' => $inv['cgst_amount'], 'sgst_amount' => $inv['sgst_amount'],
            'igst_amount' => $inv['igst_amount'], 'grand_total' => $inv['grand_total'],
            'paid_amount' => $inv['paid_amount'], 'outstanding_amount' => $inv['outstanding_amount'],
        ], $items);
        $res = Mailer::send((string) $inv['customer_email'], "Invoice {$inv['invoice_number']} from {$inv['company_name']}", "<p>Dear " . e($inv['customer_name']) . ",</p><p>Please find attached tax invoice <strong>{$inv['invoice_number']}</strong> for <strong>" . money($inv['grand_total']) . "</strong>.</p>", $pdf, $inv['invoice_number'] . '.pdf');
        Response::redirect("/invoices/{$id}", $res['sent'] ? 'success' : 'warning', $res['note']);
    }

    public function sendReminder(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $inv = Database::selectOne(
            "SELECT i.*, c.name AS customer_name, c.email AS customer_email, co.name AS company_name, co.currency_symbol
             FROM invoices i INNER JOIN customers c ON c.id = i.customer_id INNER JOIN companies co ON co.id = i.company_id
             WHERE i.id = ? AND i.company_id = ?",
            [$id, $co]
        );
        if (!$inv) {
            Response::abort(404);
        }
        $res = ReminderService::sendForInvoice($inv, 'manual');
        Response::redirect("/invoices/{$id}", $res['sent'] ? 'success' : 'warning', $res['sent'] ? 'Payment reminder sent.' : ($res['note'] ?? 'Reminder skipped.'));
    }

    private function extractItems(Request $r): array
    {
        $descs = (array) $r->input('item_description', []);
        $items = [];
        foreach ($descs as $i => $d) {
            $items[] = [
                'product_id'      => $r->input('item_product_id')[$i] ?? null,
                'description'     => $d,
                'hsn_sac_code'    => $r->input('item_hsn')[$i] ?? '',
                'quantity'        => $r->input('item_qty')[$i] ?? 1,
                'unit_price'      => $r->input('item_price')[$i] ?? 0,
                'discount_amount' => $r->input('item_discount')[$i] ?? 0,
                'tax_rate_id'     => $r->input('item_tax_rate_id')[$i] ?? null,
            ];
        }
        return $items;
    }
}
