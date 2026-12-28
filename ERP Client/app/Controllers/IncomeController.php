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
use App\Services\NumberingService;
use App\Support\Money;

final class IncomeController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $paged = Database::paginate(
            "SELECT inc.*, c.name AS customer_name, b.account_name AS bank_name
             FROM incomes inc
             LEFT JOIN customers c ON c.id = inc.customer_id
             LEFT JOIN bank_accounts b ON b.id = inc.bank_account_id
             WHERE inc.company_id = ? ORDER BY inc.income_date DESC, inc.id DESC",
            "SELECT COUNT(*) FROM incomes WHERE company_id = ?",
            [$co],
            $r->int('page', 1),
            15
        );
        $totalIncome = (string) (Database::scalar("SELECT COALESCE(SUM(total_amount),0) FROM incomes WHERE company_id = ?", [$co]) ?? '0');
        Response::view('incomes/index', [
            'title'       => 'Other Business Income',
            'paged'       => $paged,
            'totalIncome' => Money::norm($totalIncome),
            'customers'   => Database::select("SELECT id, name FROM customers WHERE company_id = ? ORDER BY name ASC", [$co]),
            'banks'       => Database::select("SELECT id, account_name FROM bank_accounts WHERE company_id = ? AND is_active = 1", [$co]),
            'accounts'    => Database::select("SELECT id, code, name FROM chart_of_accounts WHERE company_id = ? AND account_type = 'revenue' ORDER BY code ASC", [$co]),
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            $amt = Money::norm($r->input('amount', 0));
            $tax = Money::norm($r->input('tax_amount', 0));
            if (!Money::isPositive($amt)) {
                throw new \RuntimeException('Income amount must be greater than zero.');
            }
            $total = Money::add($amt, $tax);
            $docPath = null;
            if ($file = $r->file('document')) {
                $docPath = FileUploadService::store($file, 'incomes')['stored_path'];
            }

            Database::transaction(static function () use ($co, $r, $amt, $tax, $total, $docPath) {
                $num = NumberingService::next($co, 'incomes', 'income_number', 'INC');
                $date = $r->str('income_date', date('Y-m-d'));
                $bankId = $r->int('bank_account_id') ?: null;
                $incId = Database::insert('incomes', [
                    'company_id'        => $co,
                    'income_number'     => $num,
                    'category'          => $r->str('category', 'Other Income'),
                    'customer_id'       => $r->int('customer_id') ?: null,
                    'bank_account_id'   => $bankId,
                    'ledger_account_id' => $r->int('ledger_account_id') ?: AccountingService::accountIdByCode($co, '4200'),
                    'income_date'       => $date,
                    'description'       => $r->str('description', 'Business Income'),
                    'amount'            => $amt,
                    'tax_amount'        => $tax,
                    'total_amount'      => $total,
                    'payment_method'    => $r->str('payment_method', 'bank_transfer'),
                    'reference_number'  => $r->str('reference_number'),
                    'document_path'     => $docPath,
                    'status'            => 'posted',
                    'notes'             => $r->str('notes'),
                    'created_by'        => Auth::id(),
                    'created_at'        => Database::now(),
                    'updated_at'        => Database::now(),
                ]);
                $incRow = Database::selectOne('SELECT * FROM incomes WHERE id = ?', [$incId]);
                $jeId = AccountingService::postIncome($co, $incRow);
                Database::update('incomes', ['journal_entry_id' => $jeId], 'id = ?', [$incId]);
                if ($bankId) {
                    BankingService::recordMovement($co, $bankId, $date, 'deposit', 'in', $total, "Income {$num}: {$incRow['description']}", $num, $jeId, null, 'system');
                }
                AuditLogger::log('income.posted', 'incomes', $incId, "Posted income {$num} ({$total})");
            });
            Response::redirect('/incomes', 'success', 'Income recorded and posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/incomes', 'danger', $e->getMessage());
        }
    }
}
