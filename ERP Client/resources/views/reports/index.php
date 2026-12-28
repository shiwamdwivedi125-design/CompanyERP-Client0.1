<?php
$reportList = [
    'profit_loss'         => '1. Profit & Loss',
    'balance_sheet'       => '2. Balance Sheet',
    'cash_flow'           => '3. Cash Flow',
    'trial_balance'       => '4. Trial Balance',
    'general_ledger'      => '5. General Ledger',
    'ar_aging'            => '6. AR Aging',
    'ap_aging'            => '7. AP Aging',
    'tax_report'          => '8. Tax / GST',
    'income_expense'      => '9. Income & Expense',
    'bank_reconciliation' => '10. Bank Reconciliation',
];
$qs = http_build_query(['type' => $type, 'from' => $from, 'to' => $to, 'as_of' => $asOf, 'account_id' => $accountId]);
?>
<div class="page-header">
    <div><h1 class="page-title">Financial Reports</h1><p class="page-subtitle">All statutory accounting statements derive strictly from posted General Ledger entries.</p></div>
    <div class="page-actions">
        <a href="/reports?<?= e($qs) ?>&export=pdf" class="btn btn-primary btn-sm">Export PDF</a>
        <a href="/reports?<?= e($qs) ?>&export=csv" class="btn btn-outline btn-sm">Export Excel / CSV</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm">Print</button>
    </div>
</div>

<div class="tabs no-print">
    <?php foreach ($reportList as $k => $lbl): ?>
        <a class="tab-link <?= $type === $k ? 'active' : '' ?>" href="/reports?type=<?= e($k) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&as_of=<?= e($asOf) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <form method="get" action="/reports" class="filter-bar no-print">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <?php if (in_array($type, ['balance_sheet', 'trial_balance', 'ar_aging', 'ap_aging'], true)): ?>
            <label style="font-size:12px;font-weight:600;">As Of Date:</label>
            <input type="date" name="as_of" class="form-control" value="<?= e($asOf) ?>">
        <?php else: ?>
            <label style="font-size:12px;font-weight:600;">From:</label>
            <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
            <label style="font-size:12px;font-weight:600;">To:</label>
            <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
        <?php endif; ?>
        <?php if ($type === 'general_ledger'): ?>
            <select name="account_id" class="form-control" style="min-width:240px;">
                <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (int) $accountId === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['code'] . ' — ' . $a['name']) ?></option><?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button type="submit" class="btn btn-dark btn-sm">Generate Report</button>
    </form>

    <div class="card-body">
        <?php if ($type === 'profit_loss'): ?>
            <h2 style="margin-top:0;">Profit &amp; Loss Statement (<?= fmt_date($from) ?> – <?= fmt_date($to) ?>)</h2>
            <table class="erp-table">
                <thead><tr><th>Code</th><th>Account</th><th class="num">Amount</th></tr></thead>
                <tbody>
                    <tr style="background:#f8fafc;"><td colspan="3" class="fw-bold">Operating Revenue</td></tr>
                    <?php foreach ($data['revenues'] as $x): ?><tr><td class="mono"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td class="num"><?= money($x['amount']) ?></td></tr><?php endforeach; ?>
                    <tr><td colspan="2" class="fw-bold">Total Revenue</td><td class="num fw-bold"><?= money($data['total_revenue']) ?></td></tr>
                    <tr style="background:#f8fafc;"><td colspan="3" class="fw-bold">Cost of Goods / Services</td></tr>
                    <?php foreach ($data['cogs'] as $x): ?><tr><td class="mono"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td class="num"><?= money($x['amount']) ?></td></tr><?php endforeach; ?>
                    <tr><td colspan="2" class="fw-bold text-info">Gross Profit</td><td class="num fw-bold text-info"><?= money($data['gross_profit']) ?></td></tr>
                    <tr style="background:#f8fafc;"><td colspan="3" class="fw-bold">Operating Expenses</td></tr>
                    <?php foreach ($data['expenses'] as $x): ?><tr><td class="mono"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td class="num"><?= money($x['amount']) ?></td></tr><?php endforeach; ?>
                    <tr><td colspan="2" class="fw-bold">Total Operating Expenses</td><td class="num fw-bold"><?= money($data['total_opex']) ?></td></tr>
                </tbody>
                <tfoot><tr><td colspan="2">NET PROFIT / (LOSS)</td><td class="num <?= (float) $data['net_profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($data['net_profit']) ?></td></tr></tfoot>
            </table>

        <?php elseif ($type === 'balance_sheet'): ?>
            <div class="d-flex justify-between align-center mb-3">
                <h2 style="margin:0;">Balance Sheet (As of <?= fmt_date($asOf) ?>)</h2>
                <?= $data['balanced'] ? '<span class="badge badge-success">ASSETS = LIABILITIES + EQUITY (BALANCED)</span>' : '<span class="badge badge-danger">IMBALANCE</span>' ?>
            </div>
            <div class="grid-2">
                <div>
                    <h3>Assets</h3>
                    <table class="erp-table">
                        <tbody><?php foreach ($data['assets'] as $x): ?><tr><td class="mono"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td class="num fw-600"><?= money($x['amount']) ?></td></tr><?php endforeach; ?></tbody>
                        <tfoot><tr><td colspan="2">TOTAL ASSETS</td><td class="num"><?= money($data['total_assets']) ?></td></tr></tfoot>
                    </table>
                </div>
                <div>
                    <h3>Liabilities &amp; Equity</h3>
                    <table class="erp-table">
                        <tbody>
                            <tr style="background:#f8fafc;"><td colspan="3" class="fw-bold">Liabilities</td></tr>
                            <?php foreach ($data['liabilities'] as $x): ?><tr><td class="mono"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td class="num"><?= money($x['amount']) ?></td></tr><?php endforeach; ?>
                            <tr><td colspan="2" class="fw-600">Total Liabilities</td><td class="num fw-600"><?= money($data['total_liabilities']) ?></td></tr>
                            <tr style="background:#f8fafc;"><td colspan="3" class="fw-bold">Equity</td></tr>
                            <?php foreach ($data['equity'] as $x): ?><tr><td class="mono"><?= e($x['code']) ?></td><td><?= e($x['name']) ?></td><td class="num"><?= money($x['amount']) ?></td></tr><?php endforeach; ?>
                            <tr><td colspan="2" class="fw-600">Total Equity</td><td class="num fw-600"><?= money($data['total_equity']) ?></td></tr>
                        </tbody>
                        <tfoot><tr><td colspan="2">TOTAL LIABILITIES + EQUITY</td><td class="num"><?= money($data['total_liab_equity']) ?></td></tr></tfoot>
                    </table>
                </div>
            </div>

        <?php elseif ($type === 'cash_flow'): ?>
            <h2 style="margin-top:0;">Cash Flow Statement (<?= fmt_date($from) ?> – <?= fmt_date($to) ?>)</h2>
            <div class="grid-3 mb-3">
                <div class="kpi-card"><div class="kpi-label">Operating Cash Flow</div><div class="kpi-value"><?= money($data['operating']['net']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Investing Cash Flow</div><div class="kpi-value"><?= money($data['investing']['net']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Net Cash Change</div><div class="kpi-value text-success"><?= money($data['net_change']) ?></div></div>
            </div>
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Entry #</th><th>Account</th><th>Description</th><th class="num">Net Cash Flow</th></tr></thead>
                <tbody><?php foreach ($data['operating']['items'] as $x): ?><tr><td><?= fmt_date($x['entry_date']) ?></td><td class="mono"><?= e($x['entry_number']) ?></td><td><?= e($x['account_name']) ?></td><td><?= e($x['description']) ?></td><td class="num fw-600 <?= (float) $x['net'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($x['net']) ?></td></tr><?php endforeach; ?></tbody>
            </table>

        <?php elseif ($type === 'trial_balance'): ?>
            <div class="d-flex justify-between align-center mb-3"><h2 style="margin:0;">Trial Balance (As of <?= fmt_date($asOf) ?>)</h2><?= $data['balanced'] ? '<span class="badge badge-success">BALANCED</span>' : '<span class="badge badge-danger">IMBALANCE</span>' ?></div>
            <table class="erp-table">
                <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
                <tbody><?php foreach ($data['lines'] as $l): ?><tr><td class="mono"><?= e($l['code']) ?></td><td><?= e($l['name']) ?></td><td><?= ucfirst((string) $l['account_type']) ?></td><td class="num"><?= money($l['debit']) ?></td><td class="num"><?= money($l['credit']) ?></td></tr><?php endforeach; ?></tbody>
                <tfoot><tr><td colspan="3">TOTAL</td><td class="num"><?= money($data['total_debit']) ?></td><td class="num"><?= money($data['total_credit']) ?></td></tr></tfoot>
            </table>

        <?php elseif ($type === 'general_ledger'): ?>
            <h2 style="margin-top:0;">General Ledger — <?= e(($data['account']['code'] ?? '') . ' ' . ($data['account']['name'] ?? '')) ?></h2>
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Entry #</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Running Balance</th></tr></thead>
                <tbody>
                    <tr><td colspan="5" class="fw-600">Opening Balance</td><td class="num fw-600"><?= money($data['opening']) ?></td></tr>
                    <?php foreach ($data['lines'] as $l): ?><tr><td><?= fmt_date($l['entry_date']) ?></td><td class="mono"><?= e($l['entry_number']) ?></td><td><?= e($l['description']) ?></td><td class="num"><?= money($l['debit']) ?></td><td class="num"><?= money($l['credit']) ?></td><td class="num fw-600"><?= money($l['running_balance']) ?></td></tr><?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="5">Closing Balance</td><td class="num"><?= money($data['closing']) ?></td></tr></tfoot>
            </table>

        <?php elseif ($type === 'ar_aging' || $type === 'ap_aging'): ?>
            <h2 style="margin-top:0;"><?= $type === 'ar_aging' ? 'Accounts Receivable Aging' : 'Accounts Payable Aging' ?> (As of <?= fmt_date($asOf) ?>)</h2>
            <div class="grid-4 mb-3">
                <div class="kpi-card"><div class="kpi-label">Not Yet Due</div><div class="kpi-value"><?= money($data['buckets']['current']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">1–30 Days Overdue</div><div class="kpi-value"><?= money($data['buckets']['d1_30']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">31–90 Days Overdue</div><div class="kpi-value"><?= money((float) $data['buckets']['d31_60'] + (float) $data['buckets']['d61_90']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Total Outstanding</div><div class="kpi-value text-danger"><?= money($data['total']) ?></div></div>
            </div>
            <table class="erp-table">
                <thead><tr><th>Doc #</th><th>Party</th><th>Due Date</th><th class="num">Days Overdue</th><th class="num">Outstanding</th></tr></thead>
                <tbody><?php foreach ($data['items'] as $x): ?><tr><td class="mono fw-600"><?= e($x['invoice_number'] ?? $x['purchase_number']) ?></td><td><?= e($x['customer_name'] ?? $x['vendor_name']) ?></td><td><?= fmt_date($x['due_date']) ?></td><td class="num"><?= (int) $x['days_overdue'] ?></td><td class="num fw-600 text-danger"><?= money($x['outstanding_amount']) ?></td></tr><?php endforeach; ?></tbody>
            </table>

        <?php elseif ($type === 'tax_report'): ?>
            <h2 style="margin-top:0;">Tax / GST Summary Report</h2>
            <div class="grid-3 mb-3">
                <div class="kpi-card"><div class="kpi-label">Taxable Sales / Output Tax</div><div class="kpi-value"><?= money($data['output']['total'] ?? 0) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Input Tax Credit</div><div class="kpi-value text-success"><?= money($data['input']['total'] ?? 0) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Net Tax Payable</div><div class="kpi-value text-danger"><?= money($data['net_payable']) ?></div></div>
            </div>
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Source</th><th>Direction</th><th class="num">Taxable</th><th class="num">CGST</th><th class="num">SGST</th><th class="num">IGST</th><th class="num">Total Tax</th></tr></thead>
                <tbody><?php foreach ($data['records'] as $tr): ?><tr><td><?= fmt_date($tr['tax_date']) ?></td><td><?= ucfirst((string) $tr['source_type']) ?> #<?= (int) $tr['source_id'] ?></td><td><?= strtoupper((string) $tr['direction']) ?></td><td class="num"><?= money($tr['taxable_amount']) ?></td><td class="num"><?= money($tr['cgst_amount']) ?></td><td class="num"><?= money($tr['sgst_amount']) ?></td><td class="num"><?= money($tr['igst_amount']) ?></td><td class="num fw-600"><?= money($tr['total_tax']) ?></td></tr><?php endforeach; ?></tbody>
            </table>

        <?php elseif ($type === 'income_expense'): ?>
            <h2 style="margin-top:0;">Income &amp; Expense Summary (<?= fmt_date($from) ?> – <?= fmt_date($to) ?>)</h2>
            <div class="grid-3 mb-3">
                <div class="kpi-card"><div class="kpi-label">Other Income</div><div class="kpi-value text-success"><?= money($data['total_income']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Approved Expenses</div><div class="kpi-value text-danger"><?= money($data['total_expense']) ?></div></div>
                <div class="kpi-card"><div class="kpi-label">Net</div><div class="kpi-value"><?= money($data['net']) ?></div></div>
            </div>
            <table class="erp-table">
                <thead><tr><th>Date</th><th>Ref</th><th>Kind</th><th>Category</th><th>Description</th><th class="num">Amount</th></tr></thead>
                <tbody><?php foreach (array_merge($data['incomes'], $data['expenses']) as $row): ?><tr><td><?= fmt_date($row['dt']) ?></td><td class="mono"><?= e($row['num']) ?></td><td><?= e($row['kind']) ?></td><td><?= e($row['category']) ?></td><td><?= e($row['description']) ?></td><td class="num fw-600"><?= money($row['amt']) ?></td></tr><?php endforeach; ?></tbody>
            </table>

        <?php elseif ($type === 'bank_reconciliation'): ?>
            <h2 style="margin-top:0;">Bank Reconciliation Report</h2>
            <table class="erp-table">
                <thead><tr><th>Statement Date</th><th>Account</th><th class="num">Statement Balance</th><th class="num">Book Balance</th><th class="num">Difference</th><th>Matched Txns</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($data['reconciliations'] as $r): ?><tr><td><?= fmt_date($r['statement_date']) ?></td><td><?= e($r['account_name']) ?></td><td class="num"><?= money($r['statement_balance']) ?></td><td class="num"><?= money($r['book_balance']) ?></td><td class="num"><?= money($r['difference']) ?></td><td><?= (int) $r['matched_count'] ?></td><td><?= status_badge((string) $r['status']) ?></td></tr><?php endforeach; ?></tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
