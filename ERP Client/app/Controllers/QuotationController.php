<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Services\PdfService;
use App\Services\QuotationService;

final class QuotationController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $q = $r->str('q');
        $status = $r->str('status');
        $where = ['qt.company_id = ?'];
        $params = [$co];
        if ($q !== '') {
            $where[] = '(qt.quotation_number LIKE ? OR c.name LIKE ?)';
            array_push($params, "%{$q}%", "%{$q}%");
        }
        if ($status !== '') {
            $where[] = 'qt.status = ?';
            $params[] = $status;
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT qt.*, c.name AS customer_name, c.company_name
                 FROM quotations qt INNER JOIN customers c ON c.id = qt.customer_id
                 WHERE {$wSql} ORDER BY qt.id DESC";
        $cnt = "SELECT COUNT(*) FROM quotations qt INNER JOIN customers c ON c.id = qt.customer_id WHERE {$wSql}";
        $paged = Database::paginate($base, $cnt, $params, $r->int('page', 1), 15);
        Response::view('quotations/index', ['title' => 'Quotations', 'paged' => $paged, 'filters' => ['q' => $q, 'status' => $status]]);
    }

    public function create(Request $r): void
    {
        $co = current_company_id();
        Response::view('quotations/form', [
            'title'     => 'New Quotation',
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
            $id = QuotationService::create($co, $r->all(), $items);
            Response::redirect("/quotations/{$id}", 'success', 'Quotation created successfully.');
        } catch (\Throwable $e) {
            Response::redirect('/quotations/create', 'danger', $e->getMessage());
        }
    }

    public function show(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $quot = Database::selectOne(
            "SELECT qt.*, c.name AS customer_name, c.company_name, c.email AS customer_email, c.phone AS customer_phone, c.address_line1, c.city, c.state, c.gstin
             FROM quotations qt INNER JOIN customers c ON c.id = qt.customer_id
             WHERE qt.id = ? AND qt.company_id = ?",
            [$id, $co]
        );
        if (!$quot) {
            Response::abort(404);
        }
        $items = Database::select('SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC', [$id]);
        Response::view('quotations/show', ['title' => $quot['quotation_number'], 'quot' => $quot, 'items' => $items]);
    }

    public function status(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $newStatus = $r->str('status');
        if (!in_array($newStatus, ['sent', 'accepted', 'rejected', 'expired'], true)) {
            Response::redirect("/quotations/{$id}", 'danger', 'Invalid quotation status.');
        }
        $quot = Database::selectOne('SELECT * FROM quotations WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$quot || $quot['status'] === 'converted') {
            Response::redirect("/quotations/{$id}", 'danger', 'Converted quotations cannot be modified.');
        }
        $update = ['status' => $newStatus, 'updated_at' => Database::now()];
        if ($newStatus === 'sent') $update['sent_at'] = Database::now();
        if ($newStatus === 'accepted') $update['accepted_at'] = Database::now();
        if ($newStatus === 'rejected') $update['rejected_at'] = Database::now();
        Database::update('quotations', $update, 'id = ? AND company_id = ?', [$id, $co]);
        AuditLogger::log("quotation.{$newStatus}", 'quotations', $id, "Marked {$quot['quotation_number']} as {$newStatus}");
        Response::redirect("/quotations/{$id}", 'success', "Quotation marked as {$newStatus}.");
    }

    public function convert(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $invId = QuotationService::convertToInvoice($co, $id);
            Response::redirect("/invoices/{$invId}", 'success', 'Quotation converted to draft invoice! Review and post to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect("/quotations/{$id}", 'danger', $e->getMessage());
        }
    }

    public function pdf(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $quot = Database::selectOne('SELECT * FROM quotations WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$quot) {
            Response::abort(404);
        }
        $customer = Database::selectOne('SELECT * FROM customers WHERE id = ?', [(int) $quot['customer_id']]);
        $items = Database::select('SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC', [$id]);
        $bytes = PdfService::documentPdf('Quotation', current_company() ?? [], $customer ?? [], [
            'number' => $quot['quotation_number'], 'status' => $quot['status'],
            'date' => $quot['quotation_date'], 'due_date' => $quot['valid_until'], 'due_label' => 'Valid Until',
            'place_of_supply' => $quot['place_of_supply'],
            'subtotal' => $quot['subtotal'], 'discount_amount' => $quot['discount_amount'],
            'taxable_amount' => $quot['taxable_amount'], 'tax_amount' => $quot['tax_amount'],
            'cgst_amount' => $quot['cgst_amount'], 'sgst_amount' => $quot['sgst_amount'],
            'igst_amount' => $quot['igst_amount'], 'grand_total' => $quot['grand_total'],
            'notes' => $quot['notes'], 'terms' => $quot['terms'],
        ], $items);
        Response::pdf($bytes, $quot['quotation_number'] . '.pdf', $r->input('inline') === '1');
    }

    public function email(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $quot = Database::selectOne(
            "SELECT qt.*, c.name AS customer_name, c.email AS customer_email FROM quotations qt INNER JOIN customers c ON c.id = qt.customer_id WHERE qt.id = ? AND qt.company_id = ?",
            [$id, $co]
        );
        if (!$quot || empty($quot['customer_email'])) {
            Response::redirect("/quotations/{$id}", 'danger', 'Customer email address is missing.');
        }
        $items = Database::select('SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY sort_order ASC', [$id]);
        $pdf = PdfService::documentPdf('Quotation', current_company() ?? [], ['name' => $quot['customer_name'], 'email' => $quot['customer_email']], [
            'number' => $quot['quotation_number'], 'status' => $quot['status'],
            'date' => $quot['quotation_date'], 'due_date' => $quot['valid_until'], 'due_label' => 'Valid Until',
            'subtotal' => $quot['subtotal'], 'discount_amount' => $quot['discount_amount'],
            'taxable_amount' => $quot['taxable_amount'], 'tax_amount' => $quot['tax_amount'],
            'cgst_amount' => $quot['cgst_amount'], 'sgst_amount' => $quot['sgst_amount'],
            'igst_amount' => $quot['igst_amount'], 'grand_total' => $quot['grand_total'],
        ], $items);
        $res = Mailer::send((string) $quot['customer_email'], "Quotation {$quot['quotation_number']}", "<p>Please find attached quotation <strong>{$quot['quotation_number']}</strong>.</p>", $pdf, $quot['quotation_number'] . '.pdf');
        Database::update('quotations', ['status' => $quot['status'] === 'draft' ? 'sent' : $quot['status'], 'sent_at' => Database::now()], 'id = ?', [$id]);
        Response::redirect("/quotations/{$id}", $res['sent'] ? 'success' : 'warning', $res['note']);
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
