<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AccountingService;
use App\Services\NumberingService;
use App\Services\PaymentService;
use App\Services\PurchaseService;
use App\Support\Money;

final class PurchaseController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $base = "SELECT p.*, v.name AS vendor_name, v.company_name
                 FROM purchases p INNER JOIN vendors v ON v.id = p.vendor_id
                 WHERE p.company_id = ? ORDER BY p.id DESC";
        $paged = Database::paginate($base, "SELECT COUNT(*) FROM purchases WHERE company_id = ?", [$co], $r->int('page', 1), 15);
        Response::view('purchases/index', ['title' => 'Purchases & Vendor Bills', 'paged' => $paged]);
    }

    public function create(Request $r): void
    {
        $co = current_company_id();
        Response::view('purchases/form', [
            'title'    => 'New Purchase Bill',
            'vendors'  => Database::select("SELECT * FROM vendors WHERE company_id = ? AND status = 'active' ORDER BY name ASC", [$co]),
            'products' => Database::select("SELECT * FROM products_services WHERE company_id = ? AND is_active = 1 ORDER BY name ASC", [$co]),
            'taxRates' => Database::select("SELECT * FROM tax_rates WHERE company_id = ? AND is_active = 1 ORDER BY rate ASC", [$co]),
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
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
            $id = PurchaseService::create($co, $r->all(), $items, true);
            Response::redirect("/purchases/{$id}", 'success', 'Purchase bill created and posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/purchases/create', 'danger', $e->getMessage());
        }
    }

    public function show(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $pur = Database::selectOne(
            "SELECT p.*, v.name AS vendor_name, v.company_name, v.email AS vendor_email, v.gstin
             FROM purchases p INNER JOIN vendors v ON v.id = p.vendor_id
             WHERE p.id = ? AND p.company_id = ?",
            [$id, $co]
        );
        if (!$pur) {
            Response::abort(404);
        }
        $items = Database::select('SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY sort_order ASC', [$id]);
        $payments = Database::select('SELECT * FROM payments WHERE company_id = ? AND purchase_id = ? ORDER BY id DESC', [$co, $id]);
        $debitNotes = Database::select('SELECT * FROM debit_notes WHERE company_id = ? AND purchase_id = ? ORDER BY id DESC', [$co, $id]);
        $banks = Database::select('SELECT id, account_name, bank_name, account_last4 FROM bank_accounts WHERE company_id = ? AND is_active = 1', [$co]);
        Response::view('purchases/show', compact('pur', 'items', 'payments', 'debitNotes', 'banks') + ['title' => $pur['purchase_number']]);
    }

    public function recordPayment(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $data = $r->all();
            $data['purchase_id'] = $id;
            PaymentService::recordVendorPayment($co, $data);
            Response::redirect("/purchases/{$id}", 'success', 'Vendor payment recorded successfully.');
        } catch (\Throwable $e) {
            Response::redirect("/purchases/{$id}", 'danger', $e->getMessage());
        }
    }

    public function storeDebitNote(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $pur = Database::selectOne('SELECT * FROM purchases WHERE id = ? AND company_id = ?', [$id, $co]);
            if (!$pur) throw new \RuntimeException('Purchase not found.');
            $sub = Money::norm($r->input('subtotal', 0));
            $tax = Money::percent($sub, (string) $r->input('tax_rate', 0));
            $total = Money::add($sub, $tax);
            if (!Money::isPositive($sub) || Money::cmp($total, $pur['outstanding_amount']) > 0) {
                throw new \RuntimeException('Debit note amount must be positive and cannot exceed outstanding payable.');
            }
            Database::transaction(static function () use ($co, $id, $pur, $sub, $tax, $total, $r) {
                $num = NumberingService::next($co, 'debit_notes', 'note_number', 'DN');
                $lines = [
                    ['account_id' => AccountingService::accountIdByCode($co, '2000'), 'debit' => $total, 'credit' => '0.00', 'description' => "Debit Note {$num}", 'vendor_id' => (int) $pur['vendor_id']],
                    ['account_id' => AccountingService::accountIdByCode($co, '5050'), 'debit' => '0.00', 'credit' => $sub, 'description' => "Purchase Return {$num}", 'vendor_id' => (int) $pur['vendor_id']],
                ];
                if (Money::isPositive($tax)) {
                    $lines[] = ['account_id' => AccountingService::accountIdByCode($co, '1300'), 'debit' => '0.00', 'credit' => $tax, 'description' => "ITC Reversal {$num}"];
                }
                $jeId = AccountingService::postJournalEntry($co, date('Y-m-d'), "Debit Note {$num} ({$pur['purchase_number']})", $lines, 'debit_note', $id);
                Database::insert('debit_notes', [
                    'company_id' => $co, 'vendor_id' => (int) $pur['vendor_id'], 'purchase_id' => $id,
                    'journal_entry_id' => $jeId, 'note_number' => $num, 'note_date' => date('Y-m-d'),
                    'reason' => $r->str('reason', 'Purchase return'), 'subtotal' => $sub, 'tax_amount' => $tax,
                    'total_amount' => $total, 'status' => 'posted', 'created_by' => Auth::id(),
                    'created_at' => Database::now(), 'updated_at' => Database::now(),
                ]);
                PurchaseService::recalculateBalance($co, $id);
                AuditLogger::log('debit_note.issued', 'debit_notes', $id, "Issued debit note {$num} ({$total})");
            });
            Response::redirect("/purchases/{$id}", 'success', 'Debit note posted successfully.');
        } catch (\Throwable $e) {
            Response::redirect("/purchases/{$id}", 'danger', $e->getMessage());
        }
    }
}
