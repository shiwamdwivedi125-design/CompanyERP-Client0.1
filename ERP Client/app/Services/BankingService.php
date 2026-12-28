<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Support\Money;
use RuntimeException;

final class BankingService
{
    public static function recordMovement(
        int $companyId,
        int $bankAccountId,
        string $date,
        string $type,
        string $direction,
        string $amount,
        string $description,
        string $reference = '',
        ?int $journalEntryId = null,
        ?int $paymentId = null,
        string $source = 'manual',
        ?int $counterBankId = null
    ): int {
        $bank = Database::selectOne('SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?', [$bankAccountId, $companyId]);
        if (!$bank) {
            throw new RuntimeException('Bank account not found.');
        }

        $amt = Money::norm($amount);
        $newBalance = $direction === 'in'
            ? Money::add($bank['current_balance'], $amt)
            : Money::sub($bank['current_balance'], $amt);

        Database::update('bank_accounts', [
            'current_balance' => $newBalance,
            'updated_at'      => Database::now(),
        ], 'id = ? AND company_id = ?', [$bankAccountId, $companyId]);

        return Database::insert('bank_transactions', [
            'company_id'       => $companyId,
            'bank_account_id'  => $bankAccountId,
            'counter_bank_id'  => $counterBankId,
            'journal_entry_id' => $journalEntryId,
            'payment_id'       => $paymentId,
            'txn_date'         => $date,
            'txn_type'         => $type,
            'direction'        => $direction,
            'amount'           => $amt,
            'balance_after'    => $newBalance,
            'reference_number' => substr($reference, 0, 120),
            'description'      => substr($description, 0, 500),
            'source'           => $source,
            'is_reconciled'    => 0,
            'created_by'       => Auth::id(),
            'created_at'       => Database::now(),
            'updated_at'       => Database::now(),
        ]);
    }

    public static function postManualTransaction(int $companyId, array $data): int
    {
        $bankId = (int) $data['bank_account_id'];
        $bank = Database::selectOne('SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?', [$bankId, $companyId]);
        if (!$bank) {
            throw new RuntimeException('Bank account not found.');
        }
        $type = (string) $data['txn_type'];
        $amt = Money::norm($data['amount']);
        if (!Money::isPositive($amt)) {
            throw new RuntimeException('Transaction amount must be positive.');
        }
        $date = (string) ($data['txn_date'] ?? date('Y-m-d'));
        $desc = trim((string) ($data['description'] ?? ucfirst($type)));
        $ref = trim((string) ($data['reference_number'] ?? ''));

        return Database::transaction(static function () use ($companyId, $bank, $bankId, $type, $amt, $date, $desc, $ref, $data) {
            if ($type === 'transfer') {
                $toId = (int) ($data['counter_bank_id'] ?? 0);
                if ($toId <= 0 || $toId === $bankId) {
                    throw new RuntimeException('Select a different destination bank account for transfer.');
                }
                $toBank = Database::selectOne('SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?', [$toId, $companyId]);
                if (!$toBank) {
                    throw new RuntimeException('Destination bank account not found.');
                }
                $jeId = AccountingService::postJournalEntry($companyId, $date, "Bank Transfer: {$bank['account_name']} → {$toBank['account_name']}", [
                    ['account_id' => (int) $toBank['ledger_account_id'], 'debit' => $amt, 'credit' => '0.00', 'description' => $desc],
                    ['account_id' => (int) $bank['ledger_account_id'], 'debit' => '0.00', 'credit' => $amt, 'description' => $desc],
                ], 'bank_transfer', $bankId);
                $txOut = self::recordMovement($companyId, $bankId, $date, 'transfer', 'out', $amt, "Transfer to {$toBank['account_name']}: {$desc}", $ref, $jeId, null, 'manual', $toId);
                self::recordMovement($companyId, $toId, $date, 'transfer', 'in', $amt, "Transfer from {$bank['account_name']}: {$desc}", $ref, $jeId, null, 'manual', $bankId);
                return $txOut;
            }

            if ($type === 'deposit') {
                $counter = AccountingService::accountIdByCode($companyId, '3100');
                $jeId = AccountingService::postJournalEntry($companyId, $date, "Bank Deposit: {$desc}", [
                    ['account_id' => (int) $bank['ledger_account_id'], 'debit' => $amt, 'credit' => '0.00', 'description' => $desc],
                    ['account_id' => $counter, 'debit' => '0.00', 'credit' => $amt, 'description' => $desc],
                ], 'bank_txn', $bankId);
                return self::recordMovement($companyId, $bankId, $date, 'deposit', 'in', $amt, $desc, $ref, $jeId);
            }

            if ($type === 'interest') {
                $counter = AccountingService::accountIdByCode($companyId, '4300');
                $jeId = AccountingService::postJournalEntry($companyId, $date, "Bank Interest: {$desc}", [
                    ['account_id' => (int) $bank['ledger_account_id'], 'debit' => $amt, 'credit' => '0.00', 'description' => $desc],
                    ['account_id' => $counter, 'debit' => '0.00', 'credit' => $amt, 'description' => $desc],
                ], 'bank_txn', $bankId);
                return self::recordMovement($companyId, $bankId, $date, 'interest', 'in', $amt, $desc, $ref, $jeId);
            }

            if ($type === 'bank_charges') {
                $counter = AccountingService::accountIdByCode($companyId, '5850');
                $jeId = AccountingService::postJournalEntry($companyId, $date, "Bank Charges: {$desc}", [
                    ['account_id' => $counter, 'debit' => $amt, 'credit' => '0.00', 'description' => $desc],
                    ['account_id' => (int) $bank['ledger_account_id'], 'debit' => '0.00', 'credit' => $amt, 'description' => $desc],
                ], 'bank_txn', $bankId);
                return self::recordMovement($companyId, $bankId, $date, 'bank_charges', 'out', $amt, $desc, $ref, $jeId);
            }

            // withdrawal
            $counter = AccountingService::accountIdByCode($companyId, '3200');
            $jeId = AccountingService::postJournalEntry($companyId, $date, "Bank Withdrawal: {$desc}", [
                ['account_id' => $counter, 'debit' => $amt, 'credit' => '0.00', 'description' => $desc],
                ['account_id' => (int) $bank['ledger_account_id'], 'debit' => '0.00', 'credit' => $amt, 'description' => $desc],
            ], 'bank_txn', $bankId);
            return self::recordMovement($companyId, $bankId, $date, 'withdrawal', 'out', $amt, $desc, $ref, $jeId);
        });
    }

    public static function reconcile(int $companyId, int $bankAccountId, string $statementDate, string $statementBalance, array $matchedTxnIds, string $notes = ''): int
    {
        $bank = Database::selectOne('SELECT * FROM bank_accounts WHERE id = ? AND company_id = ?', [$bankAccountId, $companyId]);
        if (!$bank) {
            throw new RuntimeException('Bank account not found.');
        }

        $stmtBal = Money::norm($statementBalance);
        $bookBal = Money::norm($bank['current_balance']);
        $diff = Money::sub($stmtBal, $bookBal);

        return Database::transaction(static function () use ($companyId, $bankAccountId, $statementDate, $stmtBal, $bookBal, $diff, $matchedTxnIds, $notes, $bank) {
            $recId = Database::insert('bank_reconciliations', [
                'company_id'        => $companyId,
                'bank_account_id'   => $bankAccountId,
                'statement_date'    => $statementDate,
                'opening_balance'   => $bank['opening_balance'],
                'statement_balance' => $stmtBal,
                'book_balance'      => $bookBal,
                'difference'        => $diff,
                'matched_count'     => count($matchedTxnIds),
                'status'            => Money::eq($diff, '0.00') ? 'reconciled' : 'discrepancy',
                'notes'             => $notes,
                'reconciled_by'     => Auth::id(),
                'created_at'        => Database::now(),
                'updated_at'        => Database::now(),
            ]);

            $now = Database::now();
            foreach ($matchedTxnIds as $txId) {
                Database::update('bank_transactions', [
                    'is_reconciled'     => 1,
                    'reconciliation_id' => $recId,
                    'reconciled_at'     => $now,
                ], 'id = ? AND company_id = ? AND bank_account_id = ?', [(int) $txId, $companyId, $bankAccountId]);
            }

            if (!Money::eq($diff, '0.00')) {
                NotificationService::notify($companyId, 'reconciliation_alert', 'Bank Reconciliation Difference', "{$bank['account_name']} shows difference of {$diff}.", "/transactions/reconciliations", 'finance_staff');
            }

            AuditLogger::log('bank.reconciled', 'bank_reconciliations', $recId, "Reconciled {$bank['account_name']} (diff {$diff})");
            return $recId;
        });
    }
}
