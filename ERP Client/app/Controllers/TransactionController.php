<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\BankingService;
use App\Services\CsvService;
use App\Services\FileUploadService;

final class TransactionController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $bankId = $r->int('bank_account_id');
        $type = $r->str('txn_type');
        $where = ['bt.company_id = ?'];
        $params = [$co];
        if ($bankId > 0) {
            $where[] = 'bt.bank_account_id = ?';
            $params[] = $bankId;
        }
        if ($type !== '') {
            $where[] = 'bt.txn_type = ?';
            $params[] = $type;
        }
        $wSql = implode(' AND ', $where);
        $base = "SELECT bt.*, b.account_name AS bank_name
                 FROM bank_transactions bt INNER JOIN bank_accounts b ON b.id = bt.bank_account_id
                 WHERE {$wSql} ORDER BY bt.txn_date DESC, bt.id DESC";
        $paged = Database::paginate($base, "SELECT COUNT(*) FROM bank_transactions bt WHERE {$wSql}", $params, $r->int('page', 1), 20);
        $banks = Database::select("SELECT * FROM bank_accounts WHERE company_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC", [$co]);
        Response::view('transactions/index', [
            'title'   => 'Bank Transactions',
            'paged'   => $paged,
            'banks'   => $banks,
            'filters' => ['bank_account_id' => $bankId, 'txn_type' => $type],
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            BankingService::postManualTransaction($co, $r->all());
            Response::redirect('/transactions', 'success', 'Bank transaction recorded and posted to General Ledger.');
        } catch (\Throwable $e) {
            Response::redirect('/transactions', 'danger', $e->getMessage());
        }
    }

    public function importCsv(Request $r): void
    {
        $co = current_company_id();
        try {
            $file = $r->file('csv_file');
            if (!$file) throw new \RuntimeException('Please upload a CSV bank statement.');
            $stored = FileUploadService::store($file, 'statements');
            $fullPath = FileUploadService::validatePath($stored['stored_path']);
            $rows = CsvService::parseBankStatement($fullPath);
            if (empty($rows)) throw new \RuntimeException('No valid transactions found in CSV. Ensure columns: date, description, amount (or debit/credit), reference.');
            $bankId = $r->int('bank_account_id');
            $imported = 0;
            foreach ($rows as $row) {
                BankingService::recordMovement($co, $bankId, $row['txn_date'], $row['direction'] === 'in' ? 'deposit' : 'withdrawal', $row['direction'], $row['amount'], $row['description'], $row['reference_number'], null, null, 'csv_import');
                $imported++;
            }
            Response::redirect('/transactions/reconciliations', 'success', "Imported {$imported} bank statement transactions for matching.");
        } catch (\Throwable $e) {
            Response::redirect('/transactions', 'danger', $e->getMessage());
        }
    }

    public function reconciliations(Request $r): void
    {
        $co = current_company_id();
        $bankId = $r->int('bank_account_id');
        $banks = Database::select("SELECT * FROM bank_accounts WHERE company_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC", [$co]);
        if ($bankId <= 0 && !empty($banks)) {
            $bankId = (int) $banks[0]['id'];
        }
        $selectedBank = $bankId > 0 ? Database::selectOne('SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?', [$bankId, $co]) : null;
        $unreconciled = $bankId > 0 ? Database::select(
            "SELECT * FROM bank_transactions WHERE company_id = ? AND bank_account_id = ? AND is_reconciled = 0 ORDER BY txn_date ASC, id ASC",
            [$co, $bankId]
        ) : [];
        $history = Database::select(
            "SELECT r.*, b.account_name AS bank_name FROM bank_reconciliations r
             INNER JOIN bank_accounts b ON b.id = r.bank_account_id
             WHERE r.company_id = ? ORDER BY r.id DESC LIMIT 20",
            [$co]
        );
        Response::view('transactions/reconciliations', [
            'title'        => 'Bank Reconciliation',
            'banks'        => $banks,
            'selectedBank' => $selectedBank,
            'unreconciled' => $unreconciled,
            'history'      => $history,
        ]);
    }

    public function storeReconciliation(Request $r): void
    {
        $co = current_company_id();
        try {
            $matched = array_map('intval', (array) $r->input('matched_ids', []));
            BankingService::reconcile(
                $co,
                $r->int('bank_account_id'),
                $r->str('statement_date', date('Y-m-d')),
                (string) $r->input('statement_balance', '0'),
                $matched,
                $r->str('notes')
            );
            Response::redirect('/transactions/reconciliations?bank_account_id=' . $r->int('bank_account_id'), 'success', 'Bank reconciliation completed and logged.');
        } catch (\Throwable $e) {
            Response::redirect('/transactions/reconciliations', 'danger', $e->getMessage());
        }
    }
}
