<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\NumberingService;
use App\Support\Money;

final class VendorController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $q = $r->str('q');
        $where = ['v.company_id = ?'];
        $params = [$co];
        if ($q !== '') {
            $where[] = '(v.name LIKE ? OR v.company_name LIKE ? OR v.email LIKE ? OR v.vendor_code LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like);
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT v.*,
                        COALESCE((SELECT SUM(outstanding_amount) FROM purchases p WHERE p.vendor_id = v.id AND p.status IN ('posted','partially_paid','overdue')), 0) AS payable
                 FROM vendors v WHERE {$wSql} ORDER BY v.id DESC";
        $paged = Database::paginate($base, "SELECT COUNT(*) FROM vendors v WHERE {$wSql}", $params, $r->int('page', 1), 15);
        Response::view('vendors/index', ['title' => 'Vendors', 'paged' => $paged, 'filters' => ['q' => $q]]);
    }

    public function create(Request $r): void
    {
        Response::view('vendors/form', ['title' => 'Add Vendor', 'vendor' => null]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        $errors = Validator::validate($r->all(), ['name' => 'required|min:2|max:180', 'email' => 'email|max:180']);
        if ($errors) {
            Response::redirect('/vendors/create', 'danger', reset($errors));
        }
        $code = NumberingService::nextSimple($co, 'vendors', 'vendor_code', 'VEND');
        $now = Database::now();
        $id = Database::insert('vendors', [
            'company_id'         => $co,
            'vendor_code'        => $code,
            'name'               => $r->str('name'),
            'company_name'       => $r->str('company_name'),
            'email'              => $r->str('email'),
            'phone'              => $r->str('phone'),
            'address_line1'      => $r->str('address_line1'),
            'city'               => $r->str('city'),
            'state'              => $r->str('state'),
            'state_code'         => $r->str('state_code'),
            'postal_code'        => $r->str('postal_code'),
            'country'            => $r->str('country', 'India'),
            'gstin'              => strtoupper($r->str('gstin')),
            'tax_number'         => $r->str('tax_number'),
            'category'           => $r->str('category', 'Supplier'),
            'opening_balance'    => Money::norm($r->input('opening_balance', 0)),
            'payment_terms_days' => max(0, $r->int('payment_terms_days', 30)),
            'status'             => $r->str('status', 'active'),
            'notes'              => $r->str('notes'),
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
        AuditLogger::log('vendor.created', 'vendors', $id, "Created vendor {$code}");
        Response::redirect("/vendors/{$id}", 'success', "Vendor {$r->str('name')} created.");
    }

    public function show(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $vendor = Database::selectOne('SELECT * FROM vendors WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$vendor) {
            Response::abort(404);
        }
        $purchases = Database::select('SELECT * FROM purchases WHERE company_id = ? AND vendor_id = ? ORDER BY id DESC', [$co, $id]);
        $payments = Database::select('SELECT * FROM payments WHERE company_id = ? AND vendor_id = ? ORDER BY id DESC', [$co, $id]);
        $payable = (string) (Database::scalar(
            "SELECT COALESCE(SUM(outstanding_amount),0) FROM purchases WHERE company_id = ? AND vendor_id = ? AND status IN ('posted','partially_paid','overdue')",
            [$co, $id]
        ) ?? '0');
        $ledger = Database::select(
            "SELECT j.entry_date, j.entry_number, l.description, l.debit, l.credit
             FROM journal_entry_lines l
             INNER JOIN journal_entries j ON j.id = l.journal_entry_id
             INNER JOIN chart_of_accounts c ON c.id = l.account_id
             WHERE l.company_id = ? AND l.vendor_id = ? AND c.code = '2000'
             ORDER BY j.entry_date DESC, l.id DESC",
            [$co, $id]
        );
        Response::view('vendors/show', [
            'title'     => $vendor['name'],
            'vendor'    => $vendor,
            'purchases' => $purchases,
            'payments'  => $payments,
            'payable'   => Money::norm($payable),
            'ledger'    => $ledger,
        ]);
    }

    public function edit(Request $r): void
    {
        $vendor = Database::selectOne('SELECT * FROM vendors WHERE id = ? AND company_id = ?', [(int) $r->params['id'], current_company_id()]);
        if (!$vendor) {
            Response::abort(404);
        }
        Response::view('vendors/form', ['title' => 'Edit Vendor', 'vendor' => $vendor]);
    }

    public function update(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        Database::update('vendors', [
            'name'               => $r->str('name'),
            'company_name'       => $r->str('company_name'),
            'email'              => $r->str('email'),
            'phone'              => $r->str('phone'),
            'address_line1'      => $r->str('address_line1'),
            'city'               => $r->str('city'),
            'state'              => $r->str('state'),
            'gstin'              => strtoupper($r->str('gstin')),
            'category'           => $r->str('category', 'Supplier'),
            'payment_terms_days' => max(0, $r->int('payment_terms_days', 30)),
            'status'             => $r->str('status', 'active'),
            'notes'              => $r->str('notes'),
            'updated_at'         => Database::now(),
        ], 'id = ? AND company_id = ?', [$id, $co]);
        AuditLogger::log('vendor.updated', 'vendors', $id, "Updated vendor #{$id}");
        Response::redirect("/vendors/{$id}", 'success', 'Vendor updated successfully.');
    }
}
