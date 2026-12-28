<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\NotificationService;
use App\Services\NumberingService;
use App\Support\Money;

final class CustomerController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $q = $r->str('q');
        $status = $r->str('status');
        $where = ['c.company_id = ?'];
        $params = [$co];

        if ($q !== '') {
            $where[] = '(c.name LIKE ? OR c.company_name LIKE ? OR c.email LIKE ? OR c.customer_code LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT c.*,
                        COALESCE((SELECT SUM(outstanding_amount) FROM invoices i WHERE i.customer_id = c.id AND i.status IN ('sent','partially_paid','overdue')), 0) AS outstanding
                 FROM customers c WHERE {$wSql} ORDER BY c.id DESC";
        $cnt = "SELECT COUNT(*) FROM customers c WHERE {$wSql}";
        $paged = Database::paginate($base, $cnt, $params, $r->int('page', 1), 15);

        Response::view('customers/index', [
            'title'   => 'Customers',
            'paged'   => $paged,
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    public function create(Request $r): void
    {
        Response::view('customers/form', ['title' => 'Add Customer', 'customer' => null]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        $errors = Validator::validate($r->all(), [
            'name'  => 'required|min:2|max:180',
            'email' => 'email|max:180',
        ]);
        if ($errors) {
            Session::flash('_old', $r->all());
            Response::redirect('/customers/create', 'danger', reset($errors));
        }

        $code = NumberingService::nextSimple($co, 'customers', 'customer_code', 'CUST');
        $now = Database::now();
        $id = Database::insert('customers', [
            'company_id'         => $co,
            'customer_code'      => $code,
            'name'               => $r->str('name'),
            'company_name'       => $r->str('company_name'),
            'email'              => $r->str('email'),
            'phone'              => $r->str('phone'),
            'address_line1'      => $r->str('address_line1'),
            'address_line2'      => $r->str('address_line2'),
            'city'               => $r->str('city'),
            'state'              => $r->str('state'),
            'state_code'         => $r->str('state_code'),
            'postal_code'        => $r->str('postal_code'),
            'country'            => $r->str('country', 'India'),
            'tax_number'         => $r->str('tax_number'),
            'gstin'              => strtoupper($r->str('gstin')),
            'category'           => $r->str('category', 'Standard'),
            'opening_balance'    => Money::norm($r->input('opening_balance', 0)),
            'credit_limit'       => Money::norm($r->input('credit_limit', 0)),
            'payment_terms_days' => max(0, $r->int('payment_terms_days', 30)),
            'status'             => $r->str('status', 'active'),
            'notes'              => $r->str('notes'),
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        NotificationService::notify($co, 'customer_created', 'New Customer Added', "{$r->str('name')} ({$code}) was added.", "/customers/{$id}", 'sales_staff');
        AuditLogger::log('customer.created', 'customers', $id, "Created customer {$code} — {$r->str('name')}");
        Response::redirect("/customers/{$id}", 'success', "Customer {$r->str('name')} created successfully.");
    }

    public function show(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $customer = Database::selectOne('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$customer) {
            Response::abort(404, 'Customer not found.');
        }

        $quotations = Database::select('SELECT * FROM quotations WHERE company_id = ? AND customer_id = ? ORDER BY id DESC', [$co, $id]);
        $invoices = Database::select('SELECT * FROM invoices WHERE company_id = ? AND customer_id = ? ORDER BY id DESC', [$co, $id]);
        $payments = Database::select('SELECT * FROM payments WHERE company_id = ? AND customer_id = ? ORDER BY id DESC', [$co, $id]);
        $outstanding = (string) (Database::scalar(
            "SELECT COALESCE(SUM(outstanding_amount),0) FROM invoices WHERE company_id = ? AND customer_id = ? AND status IN ('sent','partially_paid','overdue')",
            [$co, $id]
        ) ?? '0');
        $totalBilled = (string) (Database::scalar(
            "SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE company_id = ? AND customer_id = ? AND status <> 'cancelled' AND status <> 'draft'",
            [$co, $id]
        ) ?? '0');
        $ledger = Database::select(
            "SELECT j.entry_date, j.entry_number, l.description, l.debit, l.credit, c.name AS account_name
             FROM journal_entry_lines l
             INNER JOIN journal_entries j ON j.id = l.journal_entry_id
             INNER JOIN chart_of_accounts c ON c.id = l.account_id
             WHERE l.company_id = ? AND l.customer_id = ? AND c.code = '1200'
             ORDER BY j.entry_date DESC, l.id DESC",
            [$co, $id]
        );

        Response::view('customers/show', [
            'title'       => $customer['name'],
            'customer'    => $customer,
            'quotations'  => $quotations,
            'invoices'    => $invoices,
            'payments'    => $payments,
            'outstanding' => Money::norm($outstanding),
            'totalBilled' => Money::norm($totalBilled),
            'ledger'      => $ledger,
        ]);
    }

    public function edit(Request $r): void
    {
        $customer = Database::selectOne('SELECT * FROM customers WHERE id = ? AND company_id = ?', [(int) $r->params['id'], current_company_id()]);
        if (!$customer) {
            Response::abort(404, 'Customer not found.');
        }
        Response::view('customers/form', ['title' => 'Edit Customer', 'customer' => $customer]);
    }

    public function update(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $existing = Database::selectOne('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$existing) {
            Response::abort(404, 'Customer not found.');
        }
        $errors = Validator::validate($r->all(), ['name' => 'required|min:2|max:180', 'email' => 'email|max:180']);
        if ($errors) {
            Response::redirect("/customers/{$id}/edit", 'danger', reset($errors));
        }

        Database::update('customers', [
            'name'               => $r->str('name'),
            'company_name'       => $r->str('company_name'),
            'email'              => $r->str('email'),
            'phone'              => $r->str('phone'),
            'address_line1'      => $r->str('address_line1'),
            'address_line2'      => $r->str('address_line2'),
            'city'               => $r->str('city'),
            'state'              => $r->str('state'),
            'state_code'         => $r->str('state_code'),
            'postal_code'        => $r->str('postal_code'),
            'country'            => $r->str('country', 'India'),
            'tax_number'         => $r->str('tax_number'),
            'gstin'              => strtoupper($r->str('gstin')),
            'category'           => $r->str('category', 'Standard'),
            'credit_limit'       => Money::norm($r->input('credit_limit', 0)),
            'payment_terms_days' => max(0, $r->int('payment_terms_days', 30)),
            'status'             => $r->str('status', 'active'),
            'notes'              => $r->str('notes'),
            'updated_at'         => Database::now(),
        ], 'id = ? AND company_id = ?', [$id, $co]);

        AuditLogger::log('customer.updated', 'customers', $id, "Updated customer {$existing['customer_code']}");
        Response::redirect("/customers/{$id}", 'success', 'Customer updated successfully.');
    }

    public function archive(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $existing = Database::selectOne('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$existing) {
            Response::abort(404);
        }
        $openBal = (float) (Database::scalar(
            "SELECT COALESCE(SUM(outstanding_amount),0) FROM invoices WHERE company_id = ? AND customer_id = ? AND status IN ('sent','partially_paid','overdue')",
            [$co, $id]
        ) ?? 0);
        if ($openBal > 0) {
            Response::redirect("/customers/{$id}", 'danger', 'Cannot archive customer with unpaid invoice balances (' . money($openBal) . ').');
        }
        Database::update('customers', ['status' => 'archived', 'archived_at' => Database::now(), 'updated_at' => Database::now()], 'id = ? AND company_id = ?', [$id, $co]);
        AuditLogger::log('customer.archived', 'customers', $id, "Archived customer {$existing['customer_code']}");
        Response::redirect('/customers', 'success', 'Customer archived safely (financial history preserved).');
    }
}
