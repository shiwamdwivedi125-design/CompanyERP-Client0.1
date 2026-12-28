<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AccountingService;
use App\Services\BankingService;
use App\Services\FileUploadService;
use App\Services\NotificationService;
use App\Services\NumberingService;
use App\Support\Money;

final class ExpenseController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $status = $r->str('status');
        $catId = $r->int('category_id');
        $where = ['e.company_id = ?'];
        $params = [$co];
        if ($status !== '') {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }
        if ($catId > 0) {
            $where[] = 'e.category_id = ?';
            $params[] = $catId;
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT e.*, ec.name AS category_name, v.name AS vendor_name, b.account_name AS bank_name
                 FROM expenses e
                 INNER JOIN expense_categories ec ON ec.id = e.category_id
                 LEFT JOIN vendors v ON v.id = e.vendor_id
                 LEFT JOIN bank_accounts b ON b.id = e.bank_account_id
                 WHERE {$wSql} ORDER BY e.expense_date DESC, e.id DESC";
        $paged = Database::paginate($base, "SELECT COUNT(*) FROM expenses e WHERE {$wSql}", $params, $r->int('page', 1), 15);
        $categories = Database::select('SELECT * FROM expense_categories WHERE company_id = ? ORDER BY name ASC', [$co]);
        $vendors = Database::select('SELECT id, name FROM vendors WHERE company_id = ? ORDER BY name ASC', [$co]);
        $banks = Database::select('SELECT id, account_name FROM bank_accounts WHERE company_id = ? AND is_active = 1', [$co]);

        $catSummary = Database::select(
            "SELECT ec.name, COALESCE(SUM(e.total_amount),0) AS total
             FROM expense_categories ec
             LEFT JOIN expenses e ON e.category_id = ec.id AND e.status = 'approved'
             WHERE ec.company_id = ? GROUP BY ec.id, ec.name ORDER BY total DESC",
            [$co]
        );

        Response::view('expenses/index', [
            'title'      => 'Expenses',
            'paged'      => $paged,
            'categories' => $categories,
            'vendors'    => $vendors,
            'banks'      => $banks,
            'catSummary' => $catSummary,
            'filters'    => ['status' => $status, 'category_id' => $catId],
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            $amt = Money::norm($r->input('amount', 0));
            $tax = Money::norm($r->input('tax_amount', 0));
            if (!Money::isPositive($amt)) {
                throw new \RuntimeException('Expense amount must be positive.');
            }
            $total = Money::add($amt, $tax);
            $receiptPath = null;
            if ($file = $r->file('receipt')) {
                $receiptPath = FileUploadService::store($file, 'receipts')['stored_path'];
            }
            $autoApprove = Auth::can('expenses.approve') && $r->input('approve_now') === '1';
            $num = NumberingService::next($co, 'expenses', 'expense_number', 'EXP');
            $now = Database::now();

            $eid = Database::insert('expenses', [
                'company_id'       => $co,
                'expense_number'   => $num,
                'category_id'      => $r->int('category_id'),
                'vendor_id'        => $r->int('vendor_id') ?: null,
                'bank_account_id'  => $r->int('bank_account_id') ?: null,
                'expense_date'     => $r->str('expense_date', date('Y-m-d')),
                'description'      => $r->str('description', 'Business Expense'),
                'amount'           => $amt,
                'tax_amount'       => $tax,
                'total_amount'     => $total,
                'payment_method'   => $r->str('payment_method', 'bank_transfer'),
                'reference_number' => $r->str('reference_number'),
                'status'           => 'pending',
                'receipt_path'     => $receiptPath,
                'notes'            => $r->str('notes'),
                'created_by'       => Auth::id(),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            if ($autoApprove) {
                $this->approveInternal($co, $eid);
                Response::redirect('/expenses', 'success', "Expense {$num} approved and posted to General Ledger.");
            }
            NotificationService::notify($co, 'expense_pending', "Expense {$num} Pending Approval", "Amount {$total} requires approval.", '/expenses', 'business_admin');
            AuditLogger::log('expense.created', 'expenses', $eid, "Submitted expense {$num} ({$total})");
            Response::redirect('/expenses', 'success', "Expense {$num} submitted for approval.");
        } catch (\Throwable $e) {
            Response::redirect('/expenses', 'danger', $e->getMessage());
        }
    }

    public function approve(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        try {
            $this->approveInternal($co, $id);
            Response::redirect('/expenses', 'success', 'Expense approved and posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/expenses', 'danger', $e->getMessage());
        }
    }

    public function reject(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        $exp = Database::selectOne('SELECT * FROM expenses WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$exp || $exp['status'] !== 'pending') {
            Response::redirect('/expenses', 'danger', 'Only pending expenses can be rejected.');
        }
        Database::update('expenses', [
            'status'          => 'rejected',
            'rejected_reason' => $r->str('reason', 'Rejected by approver'),
            'approved_by'     => Auth::id(),
            'approved_at'     => Database::now(),
            'updated_at'      => Database::now(),
        ], 'id = ? AND company_id = ?', [$id, $co]);
        NotificationService::notify($co, 'expense_rejected', "Expense {$exp['expense_number']} Rejected", $r->str('reason', 'Not approved.'), '/expenses', null, (int) $exp['created_by']);
        AuditLogger::log('expense.rejected', 'expenses', $id, "Rejected expense {$exp['expense_number']}");
        Response::redirect('/expenses', 'success', 'Expense rejected.');
    }

    public function receipt(Request $r): void
    {
        $co = current_company_id();
        $exp = Database::selectOne('SELECT receipt_path FROM expenses WHERE id = ? AND company_id = ?', [(int) $r->params['id'], $co]);
        if (!$exp || empty($exp['receipt_path'])) {
            Response::abort(404, 'Receipt not found.');
        }
        $path = FileUploadService::validatePath((string) $exp['receipt_path']);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        Response::download((string) file_get_contents($path), basename($path), $mime, true);
    }

    private function approveInternal(int $co, int $id): void
    {
        $exp = Database::selectOne('SELECT * FROM expenses WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$exp || $exp['status'] !== 'pending') {
            throw new \RuntimeException('Expense is not pending approval.');
        }
        Database::transaction(static function () use ($co, $id, $exp) {
            $jeId = AccountingService::postExpense($co, $exp);
            Database::update('expenses', [
                'status'           => 'approved',
                'journal_entry_id' => $jeId,
                'approved_by'      => Auth::id(),
                'approved_at'      => Database::now(),
                'updated_at'       => Database::now(),
            ], 'id = ? AND company_id = ?', [$id, $co]);
            if (!empty($exp['bank_account_id'])) {
                BankingService::recordMovement($co, (int) $exp['bank_account_id'], (string) $exp['expense_date'], 'withdrawal', 'out', (string) $exp['total_amount'], "Expense {$exp['expense_number']}: {$exp['description']}", (string) $exp['expense_number'], $jeId, null, 'system');
            }
            NotificationService::notify($co, 'expense_approved', "Expense {$exp['expense_number']} Approved", "Approved and posted to ledger.", '/expenses', null, (int) $exp['created_by']);
            AuditLogger::log('expense.approved', 'expenses', $id, "Approved expense {$exp['expense_number']} (JE #{$jeId})");
        });
    }
}
