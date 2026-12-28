<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AccountingService;
use App\Support\Money;
use App\Support\Security;

final class BankAccountController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $accounts = Database::select(
            "SELECT b.*, c.code AS ledger_code, c.name AS ledger_name
             FROM bank_accounts b INNER JOIN chart_of_accounts c ON c.id = b.ledger_account_id
             WHERE b.company_id = ? ORDER BY b.is_default DESC, b.id ASC",
            [$co]
        );
        $totalBalance = (string) (Database::scalar("SELECT COALESCE(SUM(current_balance),0) FROM bank_accounts WHERE company_id = ? AND is_active = 1", [$co]) ?? '0');
        Response::view('bank_accounts/index', [
            'title'        => 'Bank Accounts',
            'accounts'     => $accounts,
            'totalBalance' => Money::norm($totalBalance),
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        try {
            $accNo = preg_replace('/\s+/', '', $r->str('account_number'));
            $openBal = Money::norm($r->input('opening_balance', 0));
            $now = Database::now();

            Database::transaction(static function () use ($co, $r, $accNo, $openBal, $now) {
                $bankCount = (int) (Database::scalar("SELECT COUNT(*) FROM bank_accounts WHERE company_id = ?", [$co]) ?? 0);
                $code = (string) (1100 + (($bankCount + 1) * 5));
                while (Database::scalar("SELECT id FROM chart_of_accounts WHERE company_id = ? AND code = ?", [$co, $code])) {
                    $code = (string) ((int) $code + 1);
                }
                $ledgerId = Database::insert('chart_of_accounts', [
                    'company_id'     => $co,
                    'code'           => $code,
                    'name'           => 'Bank — ' . $r->str('account_name'),
                    'account_type'   => 'asset',
                    'sub_type'       => 'bank',
                    'normal_balance' => 'debit',
                    'is_system'      => 0,
                    'is_active'      => 1,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);

                $bankId = Database::insert('bank_accounts', [
                    'company_id'         => $co,
                    'ledger_account_id'  => $ledgerId,
                    'account_name'       => $r->str('account_name'),
                    'bank_name'          => $r->str('bank_name'),
                    'account_number_enc' => Security::encrypt($accNo),
                    'account_last4'      => substr($accNo, -4),
                    'ifsc_swift'         => strtoupper($r->str('ifsc_swift')),
                    'branch'             => $r->str('branch'),
                    'account_type'       => $r->str('account_type', 'current'),
                    'currency_code'      => current_company()['currency_code'] ?? 'INR',
                    'opening_balance'    => $openBal,
                    'current_balance'    => '0.00',
                    'is_default'         => $bankCount === 0 ? 1 : 0,
                    'is_active'          => 1,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);

                if (Money::isPositive($openBal)) {
                    $jeId = AccountingService::postJournalEntry($co, date('Y-m-d'), "Opening Balance — {$r->str('account_name')}", [
                        ['account_id' => $ledgerId, 'debit' => $openBal, 'credit' => '0.00', 'description' => 'Opening bank balance'],
                        ['account_id' => AccountingService::accountIdByCode($co, '3100'), 'debit' => '0.00', 'credit' => $openBal, 'description' => 'Opening balance equity'],
                    ], 'opening', $bankId);
                    \App\Services\BankingService::recordMovement($co, $bankId, date('Y-m-d'), 'deposit', 'in', $openBal, 'Opening Balance', 'OPEN-BAL', $jeId);
                }

                AuditLogger::log('bank.created', 'bank_accounts', $bankId, "Added bank account {$r->str('account_name')} (XXXX" . substr($accNo, -4) . ")");
            });
            Response::redirect('/bank-accounts', 'success', 'Bank account added securely (account number encrypted & masked).');
        } catch (\Throwable $e) {
            Response::redirect('/bank-accounts', 'danger', $e->getMessage());
        }
    }
}
