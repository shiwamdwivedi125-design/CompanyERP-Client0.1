<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Support\Money;
use RuntimeException;

/**
 * Double-Entry Accounting Engine.
 * Enforces:
 *   1. Total Debits === Total Credits (exact bcmath comparison)
 *   2. No posting into closed accounting periods
 *   3. Posted entries are immutable — corrections use Reversal Journal Entries
 *   4. Multi-company account isolation
 */
final class AccountingService
{
    public static function accountIdByCode(int $companyId, string $code): int
    {
        $id = Database::scalar(
            'SELECT id FROM chart_of_accounts WHERE company_id = ? AND code = ? AND is_active = 1',
            [$companyId, $code]
        );
        if (!$id) {
            throw new RuntimeException("Required Chart of Accounts code [{$code}] not found for company #{$companyId}.");
        }
        return (int) $id;
    }

    public static function ensurePeriodOpen(int $companyId, string $date): ?int
    {
        $closed = Database::selectOne(
            'SELECT id, name FROM accounting_periods WHERE company_id = ? AND status = ? AND ? BETWEEN start_date AND end_date',
            [$companyId, 'closed', $date]
        );
        if ($closed) {
            throw new RuntimeException("Cannot post transaction dated {$date}: accounting period [{$closed['name']}] is closed.");
        }

        $open = Database::selectOne(
            'SELECT id FROM accounting_periods WHERE company_id = ? AND status = ? AND ? BETWEEN start_date AND end_date',
            [$companyId, 'open', $date]
        );
        return $open ? (int) $open['id'] : null;
    }

    /**
     * Post a balanced double-entry journal entry.
     * Each line: ['account_id' => int, 'debit' => string|float, 'credit' => string|float, 'description' => string, 'customer_id' => ?int, 'vendor_id' => ?int]
     */
    public static function postJournalEntry(
        int $companyId,
        string $entryDate,
        string $description,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        bool $isReversal = false,
        ?int $reversedEntryId = null,
        ?string $forcedNumber = null
    ): int {
        if (count($lines) < 2) {
            throw new RuntimeException('A journal entry must contain at least two lines.');
        }

        $periodId = self::ensurePeriodOpen($companyId, $entryDate);

        $totalDr = '0.00';
        $totalCr = '0.00';
        $normalized = [];

        foreach ($lines as $line) {
            $dr = Money::norm($line['debit'] ?? '0');
            $cr = Money::norm($line['credit'] ?? '0');

            if (Money::isNegative($dr) || Money::isNegative($cr)) {
                throw new RuntimeException('Journal entry debit and credit amounts cannot be negative.');
            }
            if (Money::isPositive($dr) && Money::isPositive($cr)) {
                throw new RuntimeException('A single journal line cannot have both debit and credit values.');
            }
            if (!Money::isPositive($dr) && !Money::isPositive($cr)) {
                continue;
            }

            $accountId = (int) ($line['account_id'] ?? 0);
            $validAcc = Database::scalar(
                'SELECT id FROM chart_of_accounts WHERE id = ? AND company_id = ?',
                [$accountId, $companyId]
            );
            if (!$validAcc) {
                throw new RuntimeException("Invalid account #{$accountId} for company #{$companyId}.");
            }

            $totalDr = Money::add($totalDr, $dr);
            $totalCr = Money::add($totalCr, $cr);

            $normalized[] = [
                'account_id'  => $accountId,
                'description' => substr((string) ($line['description'] ?? $description), 0, 500),
                'debit'       => $dr,
                'credit'      => $cr,
                'customer_id' => !empty($line['customer_id']) ? (int) $line['customer_id'] : null,
                'vendor_id'   => !empty($line['vendor_id']) ? (int) $line['vendor_id'] : null,
            ];
        }

        if (count($normalized) < 2) {
            throw new RuntimeException('A journal entry must contain at least two non-zero lines.');
        }

        if (!Money::eq($totalDr, $totalCr)) {
            throw new RuntimeException(
                "Journal entry is not balanced. Total Debits ({$totalDr}) must equal Total Credits ({$totalCr})."
            );
        }

        return Database::transaction(static function () use (
            $companyId, $periodId, $entryDate, $description, $normalized,
            $totalDr, $totalCr, $referenceType, $referenceId,
            $isReversal, $reversedEntryId, $forcedNumber
        ) {
            $entryNumber = $forcedNumber ?: NumberingService::next($companyId, 'journal_entries', 'entry_number', 'JE');
            $now = Database::now();
            $userId = Auth::id();

            $entryId = Database::insert('journal_entries', [
                'company_id'        => $companyId,
                'period_id'         => $periodId,
                'entry_number'      => $entryNumber,
                'entry_date'        => $entryDate,
                'reference_type'    => $referenceType,
                'reference_id'      => $referenceId,
                'description'       => substr($description, 0, 500),
                'total_debit'       => $totalDr,
                'total_credit'      => $totalCr,
                'status'            => 'posted',
                'is_reversal'       => $isReversal ? 1 : 0,
                'reversed_entry_id' => $reversedEntryId,
                'created_by'        => $userId,
                'posted_by'         => $userId,
                'posted_at'         => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            foreach ($normalized as $ln) {
                Database::insert('journal_entry_lines', [
                    'company_id'       => $companyId,
                    'journal_entry_id' => $entryId,
                    'account_id'       => $ln['account_id'],
                    'description'      => $ln['description'],
                    'debit'            => $ln['debit'],
                    'credit'           => $ln['credit'],
                    'customer_id'      => $ln['customer_id'],
                    'vendor_id'        => $ln['vendor_id'],
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }

            AuditLogger::log(
                $isReversal ? 'journal.reversed' : 'journal.posted',
                'journal_entries',
                $entryId,
                "{$entryNumber}: {$description} (Dr/Cr {$totalDr})"
            );

            return $entryId;
        });
    }

    /**
     * Create a reversing journal entry for a posted entry (never hard-delete posted records).
     */
    public static function reverseEntry(int $companyId, int $entryId, string $reason = '', ?string $date = null): int
    {
        $entry = Database::selectOne(
            'SELECT * FROM journal_entries WHERE id = ? AND company_id = ?',
            [$entryId, $companyId]
        );
        if (!$entry) {
            throw new RuntimeException('Journal entry not found.');
        }
        if ($entry['status'] === 'reversed') {
            throw new RuntimeException("Journal entry {$entry['entry_number']} is already reversed.");
        }
        $lines = Database::select(
            'SELECT * FROM journal_entry_lines WHERE journal_entry_id = ? AND company_id = ?',
            [$entryId, $companyId]
        );

        $revLines = [];
        foreach ($lines as $ln) {
            $revLines[] = [
                'account_id'  => (int) $ln['account_id'],
                'debit'       => $ln['credit'],
                'credit'      => $ln['debit'],
                'description' => 'Reversal: ' . $ln['description'],
                'customer_id' => $ln['customer_id'],
                'vendor_id'   => $ln['vendor_id'],
            ];
        }

        $revDate = $date ?: date('Y-m-d');
        $desc = "Reversal of {$entry['entry_number']}" . ($reason ? " — {$reason}" : '');

        return Database::transaction(static function () use ($companyId, $entryId, $revDate, $desc, $revLines, $entry) {
            $revId = self::postJournalEntry(
                $companyId,
                $revDate,
                $desc,
                $revLines,
                'reversal',
                $entryId,
                true,
                $entryId
            );
            Database::update('journal_entries', ['status' => 'reversed', 'updated_at' => Database::now()], 'id = ? AND company_id = ?', [$entryId, $companyId]);
            return $revId;
        });
    }

    /**
     * Resolve default bank/cash ledger account for a payment method or selected bank account.
     */
    public static function cashOrBankAccountId(int $companyId, ?int $bankAccountId = null, string $method = 'bank_transfer'): int
    {
        if ($bankAccountId) {
            $ledgerId = Database::scalar(
                'SELECT ledger_account_id FROM bank_accounts WHERE id = ? AND company_id = ?',
                [$bankAccountId, $companyId]
            );
            if ($ledgerId) {
                return (int) $ledgerId;
            }
        }
        if (strtolower($method) === 'cash') {
            return self::accountIdByCode($companyId, '1000');
        }
        $defaultBank = Database::scalar(
            'SELECT ledger_account_id FROM bank_accounts WHERE company_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC',
            [$companyId]
        );
        return $defaultBank ? (int) $defaultBank : self::accountIdByCode($companyId, '1100');
    }

    public static function postSalesInvoice(int $companyId, array $inv): int
    {
        $arId = self::accountIdByCode($companyId, '1200');
        $revId = self::accountIdByCode($companyId, '4000');

        $lines = [
            [
                'account_id'  => $arId,
                'debit'       => $inv['grand_total'],
                'credit'      => '0.00',
                'description' => "Accounts Receivable — Invoice {$inv['invoice_number']}",
                'customer_id' => (int) $inv['customer_id'],
            ],
            [
                'account_id'  => $revId,
                'debit'       => '0.00',
                'credit'      => $inv['taxable_amount'],
                'description' => "Sales Revenue — Invoice {$inv['invoice_number']}",
                'customer_id' => (int) $inv['customer_id'],
            ],
        ];

        if (Money::isPositive($inv['cgst_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '2210'),
                'debit'       => '0.00',
                'credit'      => $inv['cgst_amount'],
                'description' => "Output CGST — {$inv['invoice_number']}",
            ];
        }
        if (Money::isPositive($inv['sgst_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '2220'),
                'debit'       => '0.00',
                'credit'      => $inv['sgst_amount'],
                'description' => "Output SGST — {$inv['invoice_number']}",
            ];
        }
        if (Money::isPositive($inv['igst_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '2230'),
                'debit'       => '0.00',
                'credit'      => $inv['igst_amount'],
                'description' => "Output IGST — {$inv['invoice_number']}",
            ];
        }
        // Fallback if tax_amount exists without GST split
        $splitSum = Money::add(Money::add($inv['cgst_amount'] ?? '0', $inv['sgst_amount'] ?? '0'), $inv['igst_amount'] ?? '0');
        $remTax = Money::sub($inv['tax_amount'] ?? '0', $splitSum);
        if (Money::isPositive($remTax)) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '2200'),
                'debit'       => '0.00',
                'credit'      => $remTax,
                'description' => "Output Tax Payable — {$inv['invoice_number']}",
            ];
        }

        return self::postJournalEntry(
            $companyId,
            (string) $inv['invoice_date'],
            "Sales Invoice {$inv['invoice_number']}",
            $lines,
            'invoice',
            (int) $inv['id']
        );
    }

    public static function postPurchaseBill(int $companyId, array $pur): int
    {
        $apId = self::accountIdByCode($companyId, '2000');
        $cogsId = self::accountIdByCode($companyId, '5000');

        $lines = [
            [
                'account_id'  => $cogsId,
                'debit'       => $pur['taxable_amount'],
                'credit'      => '0.00',
                'description' => "Purchases / COGS — Bill {$pur['purchase_number']}",
                'vendor_id'   => (int) $pur['vendor_id'],
            ],
        ];

        if (Money::isPositive($pur['cgst_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '1310'),
                'debit'       => $pur['cgst_amount'],
                'credit'      => '0.00',
                'description' => "Input CGST Credit — {$pur['purchase_number']}",
            ];
        }
        if (Money::isPositive($pur['sgst_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '1320'),
                'debit'       => $pur['sgst_amount'],
                'credit'      => '0.00',
                'description' => "Input SGST Credit — {$pur['purchase_number']}",
            ];
        }
        if (Money::isPositive($pur['igst_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '1330'),
                'debit'       => $pur['igst_amount'],
                'credit'      => '0.00',
                'description' => "Input IGST Credit — {$pur['purchase_number']}",
            ];
        }
        $splitSum = Money::add(Money::add($pur['cgst_amount'] ?? '0', $pur['sgst_amount'] ?? '0'), $pur['igst_amount'] ?? '0');
        $remTax = Money::sub($pur['tax_amount'] ?? '0', $splitSum);
        if (Money::isPositive($remTax)) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '1300'),
                'debit'       => $remTax,
                'credit'      => '0.00',
                'description' => "Input Tax Credit — {$pur['purchase_number']}",
            ];
        }

        $lines[] = [
            'account_id'  => $apId,
            'debit'       => '0.00',
            'credit'      => $pur['grand_total'],
            'description' => "Accounts Payable — Bill {$pur['purchase_number']}",
            'vendor_id'   => (int) $pur['vendor_id'],
        ];

        return self::postJournalEntry(
            $companyId,
            (string) $pur['purchase_date'],
            "Purchase Bill {$pur['purchase_number']}",
            $lines,
            'purchase',
            (int) $pur['id']
        );
    }

    public static function postCustomerPayment(int $companyId, array $pay): int
    {
        $cashBankId = self::cashOrBankAccountId($companyId, $pay['bank_account_id'] ? (int) $pay['bank_account_id'] : null, (string) $pay['payment_method']);
        $arId = self::accountIdByCode($companyId, '1200');

        return self::postJournalEntry(
            $companyId,
            (string) $pay['payment_date'],
            "Customer Payment {$pay['payment_number']}",
            [
                [
                    'account_id'  => $cashBankId,
                    'debit'       => $pay['amount'],
                    'credit'      => '0.00',
                    'description' => "Payment received ({$pay['payment_method']}) — {$pay['payment_number']}",
                    'customer_id' => $pay['customer_id'] ? (int) $pay['customer_id'] : null,
                ],
                [
                    'account_id'  => $arId,
                    'debit'       => '0.00',
                    'credit'      => $pay['amount'],
                    'description' => "AR settlement — {$pay['payment_number']}",
                    'customer_id' => $pay['customer_id'] ? (int) $pay['customer_id'] : null,
                ],
            ],
            'payment',
            (int) $pay['id']
        );
    }

    public static function postVendorPayment(int $companyId, array $pay): int
    {
        $cashBankId = self::cashOrBankAccountId($companyId, $pay['bank_account_id'] ? (int) $pay['bank_account_id'] : null, (string) $pay['payment_method']);
        $apId = self::accountIdByCode($companyId, '2000');

        return self::postJournalEntry(
            $companyId,
            (string) $pay['payment_date'],
            "Vendor Payment {$pay['payment_number']}",
            [
                [
                    'account_id'  => $apId,
                    'debit'       => $pay['amount'],
                    'credit'      => '0.00',
                    'description' => "AP settlement — {$pay['payment_number']}",
                    'vendor_id'   => $pay['vendor_id'] ? (int) $pay['vendor_id'] : null,
                ],
                [
                    'account_id'  => $cashBankId,
                    'debit'       => '0.00',
                    'credit'      => $pay['amount'],
                    'description' => "Vendor payout ({$pay['payment_method']}) — {$pay['payment_number']}",
                    'vendor_id'   => $pay['vendor_id'] ? (int) $pay['vendor_id'] : null,
                ],
            ],
            'payment',
            (int) $pay['id']
        );
    }

    public static function postExpense(int $companyId, array $exp): int
    {
        $catAccId = Database::scalar(
            'SELECT ledger_account_id FROM expense_categories WHERE id = ? AND company_id = ?',
            [(int) $exp['category_id'], $companyId]
        );
        $expAccId = $catAccId ? (int) $catAccId : self::accountIdByCode($companyId, '5900');
        $cashBankId = self::cashOrBankAccountId($companyId, $exp['bank_account_id'] ? (int) $exp['bank_account_id'] : null, (string) $exp['payment_method']);

        $lines = [
            [
                'account_id'  => $expAccId,
                'debit'       => $exp['amount'],
                'credit'      => '0.00',
                'description' => "Expense: {$exp['description']}",
                'vendor_id'   => $exp['vendor_id'] ? (int) $exp['vendor_id'] : null,
            ],
        ];
        if (Money::isPositive($exp['tax_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '1300'),
                'debit'       => $exp['tax_amount'],
                'credit'      => '0.00',
                'description' => "Input Tax — Expense {$exp['expense_number']}",
            ];
        }
        $lines[] = [
            'account_id'  => $cashBankId,
            'debit'       => '0.00',
            'credit'      => $exp['total_amount'],
            'description' => "Paid via {$exp['payment_method']} — {$exp['expense_number']}",
        ];

        return self::postJournalEntry(
            $companyId,
            (string) $exp['expense_date'],
            "Expense {$exp['expense_number']} — {$exp['description']}",
            $lines,
            'expense',
            (int) $exp['id']
        );
    }

    public static function postIncome(int $companyId, array $inc): int
    {
        $cashBankId = self::cashOrBankAccountId($companyId, $inc['bank_account_id'] ? (int) $inc['bank_account_id'] : null, (string) $inc['payment_method']);
        $incomeAccId = !empty($inc['ledger_account_id'])
            ? (int) $inc['ledger_account_id']
            : self::accountIdByCode($companyId, '4200');

        $lines = [
            [
                'account_id'  => $cashBankId,
                'debit'       => $inc['total_amount'],
                'credit'      => '0.00',
                'description' => "Income received — {$inc['income_number']}",
                'customer_id' => $inc['customer_id'] ? (int) $inc['customer_id'] : null,
            ],
            [
                'account_id'  => $incomeAccId,
                'debit'       => '0.00',
                'credit'      => $inc['amount'],
                'description' => "Income: {$inc['description']}",
                'customer_id' => $inc['customer_id'] ? (int) $inc['customer_id'] : null,
            ],
        ];
        if (Money::isPositive($inc['tax_amount'] ?? '0')) {
            $lines[] = [
                'account_id'  => self::accountIdByCode($companyId, '2200'),
                'debit'       => '0.00',
                'credit'      => $inc['tax_amount'],
                'description' => "Output Tax — Income {$inc['income_number']}",
            ];
        }

        return self::postJournalEntry(
            $companyId,
            (string) $inc['income_date'],
            "Income {$inc['income_number']} — {$inc['description']}",
            $lines,
            'income',
            (int) $inc['id']
        );
    }
}
