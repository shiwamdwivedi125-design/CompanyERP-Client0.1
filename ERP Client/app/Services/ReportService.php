<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Money;

/**
 * Financial Reporting Engine.
 * ALL core accounting statements (Trial Balance, P&L, Balance Sheet, Cash Flow, General Ledger)
 * derive strictly from posted double-entry journal_entry_lines!
 */
final class ReportService
{
    public static function trialBalance(int $companyId, ?string $asOf = null): array
    {
        $asOf = $asOf ?: date('Y-m-d');
        $rows = Database::select(
            "SELECT c.id, c.code, c.name, c.account_type, c.normal_balance,
                    COALESCE(SUM(CASE WHEN j.status IN ('posted','reversed') AND j.entry_date <= ? THEN l.debit ELSE 0 END), 0) AS total_debit,
                    COALESCE(SUM(CASE WHEN j.status IN ('posted','reversed') AND j.entry_date <= ? THEN l.credit ELSE 0 END), 0) AS total_credit
             FROM chart_of_accounts c
             LEFT JOIN journal_entry_lines l ON l.account_id = c.id AND l.company_id = c.company_id
             LEFT JOIN journal_entries j ON j.id = l.journal_entry_id
             WHERE c.company_id = ?
             GROUP BY c.id, c.code, c.name, c.account_type, c.normal_balance
             ORDER BY c.code ASC",
            [$asOf, $asOf, $companyId]
        );

        $lines = [];
        $sumDr = '0.00';
        $sumCr = '0.00';
        foreach ($rows as $r) {
            $dr = Money::norm($r['total_debit']);
            $cr = Money::norm($r['total_credit']);
            $diff = Money::sub($dr, $cr);
            if (Money::eq($dr, '0.00') && Money::eq($cr, '0.00')) {
                continue;
            }
            $drBal = Money::isPositive($diff) ? $diff : '0.00';
            $crBal = Money::isNegative($diff) ? Money::sub('0.00', $diff) : '0.00';
            $sumDr = Money::add($sumDr, $drBal);
            $sumCr = Money::add($sumCr, $crBal);
            $lines[] = [
                'account_id'   => (int) $r['id'],
                'code'         => $r['code'],
                'name'         => $r['name'],
                'account_type' => $r['account_type'],
                'debit'        => $drBal,
                'credit'       => $crBal,
            ];
        }

        return [
            'as_of'       => $asOf,
            'lines'       => $lines,
            'total_debit' => $sumDr,
            'total_credit'=> $sumCr,
            'balanced'    => Money::eq($sumDr, $sumCr),
        ];
    }

    public static function profitAndLoss(int $companyId, string $from, string $to): array
    {
        $rows = Database::select(
            "SELECT c.code, c.name, c.account_type, c.sub_type, c.normal_balance,
                    COALESCE(SUM(l.debit), 0) AS dr,
                    COALESCE(SUM(l.credit), 0) AS cr
             FROM chart_of_accounts c
             INNER JOIN journal_entry_lines l ON l.account_id = c.id AND l.company_id = c.company_id
             INNER JOIN journal_entries j ON j.id = l.journal_entry_id
             WHERE c.company_id = ?
               AND c.account_type IN ('revenue','expense')
               AND j.status IN ('posted','reversed')
               AND j.entry_date BETWEEN ? AND ?
             GROUP BY c.code, c.name, c.account_type, c.sub_type, c.normal_balance
             ORDER BY c.code ASC",
            [$companyId, $from, $to]
        );

        $revenues = [];
        $cogs = [];
        $expenses = [];
        $totalRev = '0.00';
        $totalCogs = '0.00';
        $totalOpex = '0.00';

        foreach ($rows as $r) {
            if ($r['account_type'] === 'revenue') {
                $bal = Money::sub($r['cr'], $r['dr']);
                if (Money::eq($bal, '0.00')) {
                    continue;
                }
                $revenues[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $bal];
                $totalRev = Money::add($totalRev, $bal);
            } else {
                $bal = Money::sub($r['dr'], $r['cr']);
                if (Money::eq($bal, '0.00')) {
                    continue;
                }
                if ($r['sub_type'] === 'cogs' || str_starts_with((string) $r['code'], '50')) {
                    $cogs[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $bal];
                    $totalCogs = Money::add($totalCogs, $bal);
                } else {
                    $expenses[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $bal];
                    $totalOpex = Money::add($totalOpex, $bal);
                }
            }
        }

        $grossProfit = Money::sub($totalRev, $totalCogs);
        $netProfit = Money::sub($grossProfit, $totalOpex);
        $totalExp = Money::add($totalCogs, $totalOpex);

        return [
            'from'          => $from,
            'to'            => $to,
            'revenues'      => $revenues,
            'cogs'          => $cogs,
            'expenses'      => $expenses,
            'total_revenue' => $totalRev,
            'total_cogs'    => $totalCogs,
            'gross_profit'  => $grossProfit,
            'total_opex'    => $totalOpex,
            'total_expense' => $totalExp,
            'net_profit'    => $netProfit,
        ];
    }

    public static function balanceSheet(int $companyId, ?string $asOf = null): array
    {
        $asOf = $asOf ?: date('Y-m-d');
        $rows = Database::select(
            "SELECT c.code, c.name, c.account_type, c.normal_balance,
                    COALESCE(SUM(CASE WHEN j.status IN ('posted','reversed') AND j.entry_date <= ? THEN l.debit ELSE 0 END), 0) AS dr,
                    COALESCE(SUM(CASE WHEN j.status IN ('posted','reversed') AND j.entry_date <= ? THEN l.credit ELSE 0 END), 0) AS cr
             FROM chart_of_accounts c
             LEFT JOIN journal_entry_lines l ON l.account_id = c.id AND l.company_id = c.company_id
             LEFT JOIN journal_entries j ON j.id = l.journal_entry_id
             WHERE c.company_id = ?
             GROUP BY c.code, c.name, c.account_type, c.normal_balance
             ORDER BY c.code ASC",
            [$asOf, $asOf, $companyId]
        );

        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalAssets = '0.00';
        $totalLiab = '0.00';
        $totalEq = '0.00';
        $retainedEarnings = '0.00';

        foreach ($rows as $r) {
            $type = $r['account_type'];
            if ($type === 'asset') {
                $bal = Money::sub($r['dr'], $r['cr']);
                if (!Money::eq($bal, '0.00')) {
                    $assets[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $bal];
                    $totalAssets = Money::add($totalAssets, $bal);
                }
            } elseif ($type === 'liability') {
                $bal = Money::sub($r['cr'], $r['dr']);
                if (!Money::eq($bal, '0.00')) {
                    $liabilities[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $bal];
                    $totalLiab = Money::add($totalLiab, $bal);
                }
            } elseif ($type === 'equity') {
                $bal = Money::sub($r['cr'], $r['dr']);
                if (!Money::eq($bal, '0.00')) {
                    $equity[] = ['code' => $r['code'], 'name' => $r['name'], 'amount' => $bal];
                    $totalEq = Money::add($totalEq, $bal);
                }
            } elseif ($type === 'revenue') {
                $retainedEarnings = Money::add($retainedEarnings, Money::sub($r['cr'], $r['dr']));
            } elseif ($type === 'expense') {
                $retainedEarnings = Money::sub($retainedEarnings, Money::sub($r['dr'], $r['cr']));
            }
        }

        if (!Money::eq($retainedEarnings, '0.00')) {
            $equity[] = ['code' => '3999', 'name' => 'Current Period Net Profit / (Loss)', 'amount' => $retainedEarnings];
            $totalEq = Money::add($totalEq, $retainedEarnings);
        }

        $totalLiabEq = Money::add($totalLiab, $totalEq);

        return [
            'as_of'             => $asOf,
            'assets'            => $assets,
            'liabilities'       => $liabilities,
            'equity'            => $equity,
            'total_assets'      => $totalAssets,
            'total_liabilities' => $totalLiab,
            'total_equity'      => $totalEq,
            'total_liab_equity' => $totalLiabEq,
            'balanced'          => Money::eq($totalAssets, $totalLiabEq),
        ];
    }

    public static function cashFlow(int $companyId, string $from, string $to): array
    {
        $cashLines = Database::select(
            "SELECT j.entry_date, j.entry_number, j.reference_type, j.description, l.debit, l.credit, c.name AS account_name
             FROM journal_entry_lines l
             INNER JOIN journal_entries j ON j.id = l.journal_entry_id
             INNER JOIN chart_of_accounts c ON c.id = l.account_id
             WHERE l.company_id = ?
               AND c.sub_type IN ('cash','bank')
               AND j.status IN ('posted','reversed')
               AND j.entry_date BETWEEN ? AND ?
             ORDER BY j.entry_date ASC, j.id ASC",
            [$companyId, $from, $to]
        );

        $operating = ['in' => '0.00', 'out' => '0.00', 'items' => []];
        $investing = ['in' => '0.00', 'out' => '0.00', 'items' => []];
        $financing = ['in' => '0.00', 'out' => '0.00', 'items' => []];

        foreach ($cashLines as $ln) {
            $net = Money::sub($ln['debit'], $ln['credit']);
            $ref = (string) ($ln['reference_type'] ?? '');
            $bucket = 'operating';
            if (str_contains($ref, 'asset')) {
                $bucket = 'investing';
            } elseif (in_array($ref, ['opening', 'bank_txn', 'equity'], true) && str_contains(strtolower((string) $ln['description']), 'capital')) {
                $bucket = 'financing';
            }
            if ($ref === 'bank_transfer') {
                continue; // internal transfers net to zero
            }
            if ($bucket === 'operating') {
                if (Money::isPositive($net)) $operating['in'] = Money::add($operating['in'], $net);
                else $operating['out'] = Money::add($operating['out'], Money::sub('0', $net));
                $operating['items'][] = $ln + ['net' => $net];
            } elseif ($bucket === 'investing') {
                if (Money::isPositive($net)) $investing['in'] = Money::add($investing['in'], $net);
                else $investing['out'] = Money::add($investing['out'], Money::sub('0', $net));
                $investing['items'][] = $ln + ['net' => $net];
            } else {
                if (Money::isPositive($net)) $financing['in'] = Money::add($financing['in'], $net);
                else $financing['out'] = Money::add($financing['out'], Money::sub('0', $net));
                $financing['items'][] = $ln + ['net' => $net];
            }
        }

        $opNet = Money::sub($operating['in'], $operating['out']);
        $invNet = Money::sub($investing['in'], $investing['out']);
        $finNet = Money::sub($financing['in'], $financing['out']);
        $netChange = Money::add(Money::add($opNet, $invNet), $finNet);

        return [
            'from'       => $from,
            'to'         => $to,
            'operating'  => $operating + ['net' => $opNet],
            'investing'  => $investing + ['net' => $invNet],
            'financing'  => $financing + ['net' => $finNet],
            'net_change' => $netChange,
        ];
    }

    public static function generalLedger(int $companyId, int $accountId, string $from, string $to): array
    {
        $account = Database::selectOne('SELECT * FROM chart_of_accounts WHERE id = ? AND company_id = ?', [$accountId, $companyId]);
        if (!$account) {
            return ['account' => null, 'opening' => '0.00', 'lines' => [], 'closing' => '0.00'];
        }

        $opRow = Database::selectOne(
            "SELECT COALESCE(SUM(l.debit), 0) AS dr, COALESCE(SUM(l.credit), 0) AS cr
             FROM journal_entry_lines l
             INNER JOIN journal_entries j ON j.id = l.journal_entry_id
             WHERE l.company_id = ? AND l.account_id = ? AND j.status IN ('posted','reversed') AND j.entry_date < ?",
            [$companyId, $accountId, $from]
        );
        $opening = $account['normal_balance'] === 'debit'
            ? Money::sub($opRow['dr'] ?? 0, $opRow['cr'] ?? 0)
            : Money::sub($opRow['cr'] ?? 0, $opRow['dr'] ?? 0);

        $rows = Database::select(
            "SELECT j.entry_date, j.entry_number, j.reference_type, j.status, l.description, l.debit, l.credit, l.journal_entry_id
             FROM journal_entry_lines l
             INNER JOIN journal_entries j ON j.id = l.journal_entry_id
             WHERE l.company_id = ? AND l.account_id = ? AND j.status IN ('posted','reversed') AND j.entry_date BETWEEN ? AND ?
             ORDER BY j.entry_date ASC, j.id ASC, l.id ASC",
            [$companyId, $accountId, $from, $to]
        );

        $running = $opening;
        $lines = [];
        foreach ($rows as $r) {
            $delta = $account['normal_balance'] === 'debit'
                ? Money::sub($r['debit'], $r['credit'])
                : Money::sub($r['credit'], $r['debit']);
            $running = Money::add($running, $delta);
            $r['running_balance'] = $running;
            $lines[] = $r;
        }

        return [
            'account' => $account,
            'opening' => $opening,
            'lines'   => $lines,
            'closing' => $running,
        ];
    }

    public static function arAging(int $companyId, ?string $asOf = null): array
    {
        $asOf = $asOf ?: date('Y-m-d');
        $rows = Database::select(
            "SELECT i.id, i.invoice_number, i.invoice_date, i.due_date, i.grand_total, i.paid_amount, i.outstanding_amount,
                    c.name AS customer_name, c.company_name
             FROM invoices i
             INNER JOIN customers c ON c.id = i.customer_id
             WHERE i.company_id = ? AND i.status IN ('sent','partially_paid','overdue') AND i.outstanding_amount > 0
             ORDER BY i.due_date ASC",
            [$companyId]
        );

        $buckets = ['current' => '0.00', 'd1_30' => '0.00', 'd31_60' => '0.00', 'd61_90' => '0.00', 'd90_plus' => '0.00'];
        $total = '0.00';
        $items = [];
        foreach ($rows as $r) {
            $days = (int) floor((strtotime($asOf) - strtotime($r['due_date'])) / 86400);
            $amt = Money::norm($r['outstanding_amount']);
            $r['days_overdue'] = max(0, $days);
            if ($days <= 0) $buckets['current'] = Money::add($buckets['current'], $amt);
            elseif ($days <= 30) $buckets['d1_30'] = Money::add($buckets['d1_30'], $amt);
            elseif ($days <= 60) $buckets['d31_60'] = Money::add($buckets['d31_60'], $amt);
            elseif ($days <= 90) $buckets['d61_90'] = Money::add($buckets['d61_90'], $amt);
            else $buckets['d90_plus'] = Money::add($buckets['d90_plus'], $amt);
            $total = Money::add($total, $amt);
            $items[] = $r;
        }
        return ['as_of' => $asOf, 'items' => $items, 'buckets' => $buckets, 'total' => $total];
    }

    public static function apAging(int $companyId, ?string $asOf = null): array
    {
        $asOf = $asOf ?: date('Y-m-d');
        $rows = Database::select(
            "SELECT p.id, p.purchase_number, p.purchase_date, p.due_date, p.grand_total, p.paid_amount, p.outstanding_amount,
                    v.name AS vendor_name, v.company_name
             FROM purchases p
             INNER JOIN vendors v ON v.id = p.vendor_id
             WHERE p.company_id = ? AND p.status IN ('posted','partially_paid','overdue') AND p.outstanding_amount > 0
             ORDER BY p.due_date ASC",
            [$companyId]
        );

        $buckets = ['current' => '0.00', 'd1_30' => '0.00', 'd31_60' => '0.00', 'd61_90' => '0.00', 'd90_plus' => '0.00'];
        $total = '0.00';
        $items = [];
        foreach ($rows as $r) {
            $days = (int) floor((strtotime($asOf) - strtotime($r['due_date'])) / 86400);
            $amt = Money::norm($r['outstanding_amount']);
            $r['days_overdue'] = max(0, $days);
            if ($days <= 0) $buckets['current'] = Money::add($buckets['current'], $amt);
            elseif ($days <= 30) $buckets['d1_30'] = Money::add($buckets['d1_30'], $amt);
            elseif ($days <= 60) $buckets['d31_60'] = Money::add($buckets['d31_60'], $amt);
            elseif ($days <= 90) $buckets['d61_90'] = Money::add($buckets['d61_90'], $amt);
            else $buckets['d90_plus'] = Money::add($buckets['d90_plus'], $amt);
            $total = Money::add($total, $amt);
            $items[] = $r;
        }
        return ['as_of' => $asOf, 'items' => $items, 'buckets' => $buckets, 'total' => $total];
    }

    public static function taxSummary(int $companyId, string $from, string $to): array
    {
        $output = Database::selectOne(
            "SELECT COALESCE(SUM(taxable_amount),0) AS taxable, COALESCE(SUM(cgst_amount),0) AS cgst,
                    COALESCE(SUM(sgst_amount),0) AS sgst, COALESCE(SUM(igst_amount),0) AS igst,
                    COALESCE(SUM(total_tax),0) AS total
             FROM tax_records WHERE company_id = ? AND direction = 'output' AND tax_date BETWEEN ? AND ?",
            [$companyId, $from, $to]
        );
        $input = Database::selectOne(
            "SELECT COALESCE(SUM(taxable_amount),0) AS taxable, COALESCE(SUM(cgst_amount),0) AS cgst,
                    COALESCE(SUM(sgst_amount),0) AS sgst, COALESCE(SUM(igst_amount),0) AS igst,
                    COALESCE(SUM(total_tax),0) AS total
             FROM tax_records WHERE company_id = ? AND direction = 'input' AND tax_date BETWEEN ? AND ?",
            [$companyId, $from, $to]
        );
        $records = Database::select(
            "SELECT * FROM tax_records WHERE company_id = ? AND tax_date BETWEEN ? AND ? ORDER BY tax_date DESC, id DESC",
            [$companyId, $from, $to]
        );

        return [
            'from'        => $from,
            'to'          => $to,
            'output'      => $output,
            'input'       => $input,
            'net_payable' => Money::sub($output['total'] ?? 0, $input['total'] ?? 0),
            'records'     => $records,
        ];
    }
}
