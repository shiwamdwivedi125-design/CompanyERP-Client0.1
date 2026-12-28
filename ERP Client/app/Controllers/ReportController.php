<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\CsvService;
use App\Services\PdfService;
use App\Services\ReportService;
use App\Support\Money;

final class ReportController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $type = $r->str('type', 'profit_loss');
        $from = $r->str('from', date('Y-01-01'));
        $to = $r->str('to', date('Y-m-d'));
        $asOf = $r->str('as_of', date('Y-m-d'));
        $export = $r->str('export');

        $data = [];
        $accounts = Database::select('SELECT id, code, name FROM chart_of_accounts WHERE company_id = ? ORDER BY code ASC', [$co]);
        $accountId = $r->int('account_id', (int) ($accounts[0]['id'] ?? 0));

        switch ($type) {
            case 'balance_sheet':
                $data = ReportService::balanceSheet($co, $asOf);
                $this->maybeExport($export, 'Balance Sheet', "As of {$asOf}", ['Code', 'Section', 'Account', 'Amount'],
                    array_merge(
                        array_map(fn ($x) => [$x['code'], 'Asset', $x['name'], $x['amount']], $data['assets']),
                        array_map(fn ($x) => [$x['code'], 'Liability', $x['name'], $x['amount']], $data['liabilities']),
                        array_map(fn ($x) => [$x['code'], 'Equity', $x['name'], $x['amount']], $data['equity'])
                    ),
                    ['', 'TOTAL ASSETS', $data['total_assets'], 'L+E: ' . $data['total_liab_equity']]
                );
                break;

            case 'cash_flow':
                $data = ReportService::cashFlow($co, $from, $to);
                $this->maybeExport($export, 'Cash Flow Statement', "{$from} to {$to}", ['Date', 'Entry #', 'Description', 'Net Cash'],
                    array_map(fn ($x) => [$x['entry_date'], $x['entry_number'], $x['description'], $x['net']], $data['operating']['items']),
                    ['', '', 'Net Cash Change', $data['net_change']]
                );
                break;

            case 'trial_balance':
                $data = ReportService::trialBalance($co, $asOf);
                $this->maybeExport($export, 'Trial Balance', "As of {$asOf}", ['Code', 'Account', 'Type', 'Debit', 'Credit'],
                    array_map(fn ($x) => [$x['code'], $x['name'], ucfirst($x['account_type']), $x['debit'], $x['credit']], $data['lines']),
                    ['', 'TOTAL', '', $data['total_debit'], $data['total_credit']]
                );
                break;

            case 'general_ledger':
                $data = $accountId > 0 ? ReportService::generalLedger($co, $accountId, $from, $to) : ['account' => null, 'opening' => '0.00', 'lines' => [], 'closing' => '0.00'];
                $this->maybeExport($export, 'General Ledger', "{$from} to {$to}", ['Date', 'Entry #', 'Description', 'Debit', 'Credit', 'Balance'],
                    array_map(fn ($x) => [$x['entry_date'], $x['entry_number'], $x['description'], $x['debit'], $x['credit'], $x['running_balance']], $data['lines']),
                    ['', '', 'Closing Balance', '', '', $data['closing']]
                );
                break;

            case 'ar_aging':
                $data = ReportService::arAging($co, $asOf);
                $this->maybeExport($export, 'Accounts Receivable Aging', "As of {$asOf}", ['Invoice', 'Customer', 'Due Date', 'Days Overdue', 'Outstanding'],
                    array_map(fn ($x) => [$x['invoice_number'], $x['customer_name'], $x['due_date'], $x['days_overdue'], $x['outstanding_amount']], $data['items']),
                    ['', '', '', 'TOTAL AR', $data['total']]
                );
                break;

            case 'ap_aging':
                $data = ReportService::apAging($co, $asOf);
                $this->maybeExport($export, 'Accounts Payable Aging', "As of {$asOf}", ['Bill #', 'Vendor', 'Due Date', 'Days Overdue', 'Outstanding'],
                    array_map(fn ($x) => [$x['purchase_number'], $x['vendor_name'], $x['due_date'], $x['days_overdue'], $x['outstanding_amount']], $data['items']),
                    ['', '', '', 'TOTAL AP', $data['total']]
                );
                break;

            case 'tax_report':
                $data = ReportService::taxSummary($co, $from, $to);
                $this->maybeExport($export, 'GST / Tax Summary Report', "{$from} to {$to}", ['Date', 'Type', 'Direction', 'Taxable', 'CGST', 'SGST', 'IGST', 'Total Tax'],
                    array_map(fn ($x) => [$x['tax_date'], $x['source_type'], $x['direction'], $x['taxable_amount'], $x['cgst_amount'], $x['sgst_amount'], $x['igst_amount'], $x['total_tax']], $data['records']),
                    ['', '', 'Net Payable', '', '', '', '', $data['net_payable']]
                );
                break;

            case 'income_expense':
                $incomes = Database::select("SELECT income_date AS dt, income_number AS num, category, description, total_amount AS amt, 'Income' AS kind FROM incomes WHERE company_id = ? AND income_date BETWEEN ? AND ?", [$co, $from, $to]);
                $expenses = Database::select("SELECT e.expense_date AS dt, e.expense_number AS num, ec.name AS category, e.description, e.total_amount AS amt, 'Expense' AS kind FROM expenses e INNER JOIN expense_categories ec ON ec.id = e.category_id WHERE e.company_id = ? AND e.status = 'approved' AND e.expense_date BETWEEN ? AND ?", [$co, $from, $to]);
                $sumInc = '0.00'; foreach ($incomes as $x) $sumInc = Money::add($sumInc, $x['amt']);
                $sumExp = '0.00'; foreach ($expenses as $x) $sumExp = Money::add($sumExp, $x['amt']);
                $data = ['incomes' => $incomes, 'expenses' => $expenses, 'total_income' => $sumInc, 'total_expense' => $sumExp, 'net' => Money::sub($sumInc, $sumExp)];
                $this->maybeExport($export, 'Income & Expense Report', "{$from} to {$to}", ['Date', 'Ref', 'Kind', 'Category', 'Description', 'Amount'],
                    array_map(fn ($x) => [$x['dt'], $x['num'], $x['kind'], $x['category'], $x['description'], $x['amt']], array_merge($incomes, $expenses)),
                    ['', '', '', '', 'NET', $data['net']]
                );
                break;

            case 'bank_reconciliation':
                $rows = Database::select(
                    "SELECT r.*, b.account_name FROM bank_reconciliations r INNER JOIN bank_accounts b ON b.id = r.bank_account_id WHERE r.company_id = ? ORDER BY r.statement_date DESC, r.id DESC",
                    [$co]
                );
                $data = ['reconciliations' => $rows];
                $this->maybeExport($export, 'Bank Reconciliation Report', "As of {$asOf}", ['Date', 'Account', 'Statement Bal', 'Book Bal', 'Diff', 'Status'],
                    array_map(fn ($x) => [$x['statement_date'], $x['account_name'], $x['statement_balance'], $x['book_balance'], $x['difference'], $x['status']], $rows)
                );
                break;

            default:
                $type = 'profit_loss';
                $data = ReportService::profitAndLoss($co, $from, $to);
                $rows = array_merge(
                    array_map(fn ($x) => [$x['code'], 'Revenue', $x['name'], $x['amount']], $data['revenues']),
                    array_map(fn ($x) => [$x['code'], 'COGS', $x['name'], $x['amount']], $data['cogs']),
                    array_map(fn ($x) => [$x['code'], 'Operating Expense', $x['name'], $x['amount']], $data['expenses'])
                );
                $this->maybeExport($export, 'Profit and Loss Statement', "{$from} to {$to}", ['Code', 'Category', 'Account', 'Amount'], $rows, ['', 'NET PROFIT', '', $data['net_profit']]);
                break;
        }

        Response::view('reports/index', compact('type', 'from', 'to', 'asOf', 'data', 'accounts', 'accountId') + ['title' => 'Financial Reports']);
    }

    private function maybeExport(string $export, string $title, string $subtitle, array $headers, array $rows, array $totals = []): void
    {
        if ($export === 'csv') {
            Response::csv(CsvService::generate($headers, $totals ? array_merge($rows, [$totals]) : $rows), str_slug($title) . '.csv');
        }
        if ($export === 'pdf') {
            $bytes = PdfService::reportPdf($title, current_company() ?? [], $subtitle, $headers, $rows, $totals);
            Response::pdf($bytes, str_slug($title) . '.pdf');
        }
    }
}
