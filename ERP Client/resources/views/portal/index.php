<div class="page-header">
    <div><h1 class="page-title">Customer Portal</h1><p class="page-subtitle">View your invoices, download PDFs, inspect quotations, and track payment history.</p></div>
</div>

<div class="grid-3 mb-3">
    <div class="kpi-card"><div class="kpi-label">Outstanding Balance</div><div class="kpi-value <?= (float) $outstanding > 0 ? 'text-danger' : 'text-success' ?>"><?= money($outstanding) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Total Paid</div><div class="kpi-value text-success"><?= money($totalPaid) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Online Payment Gateway</div><div class="kpi-value" style="font-size:15px;margin-top:10px;"><?= e($gateway['configured'] ? strtoupper($gateway['gateway']) . ' Ready' : 'Not Configured') ?></div><div class="kpi-meta"><?= e($gateway['message']) ?></div></div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">My Invoices</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Invoice #</th><th>Date</th><th>Due Date</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance Due</th><th>Status</th><th>PDF</th></tr></thead>
            <tbody>
            <?php if (empty($invoices)): ?><tr><td colspan="8" class="empty-state">No invoices available yet.</td></tr>
            <?php else: foreach ($invoices as $inv): ?>
                <tr>
                    <td class="mono fw-600"><?= e($inv['invoice_number']) ?></td>
                    <td><?= fmt_date($inv['invoice_date']) ?></td>
                    <td><?= fmt_date($inv['due_date']) ?></td>
                    <td class="num"><?= money($inv['grand_total']) ?></td>
                    <td class="num text-success"><?= money($inv['paid_amount']) ?></td>
                    <td class="num text-danger fw-600"><?= money($inv['outstanding_amount']) ?></td>
                    <td><?= status_badge((string) $inv['status']) ?></td>
                    <td><a href="/portal/invoices/<?= (int) $inv['id'] ?>/pdf" class="btn btn-primary btn-sm">Download PDF</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">My Quotations</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Quote #</th><th>Date</th><th>Valid Until</th><th class="num">Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($quotations)): ?><tr><td colspan="5" class="empty-state">No quotations yet.</td></tr>
                <?php else: foreach ($quotations as $q): ?>
                    <tr><td class="mono fw-600"><?= e($q['quotation_number']) ?></td><td><?= fmt_date($q['quotation_date']) ?></td><td><?= fmt_date($q['valid_until']) ?></td><td class="num"><?= money($q['grand_total']) ?></td><td><?= status_badge((string) $q['status']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Payment History</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Payment #</th><th>Invoice</th><th>Date</th><th>Method</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?><tr><td colspan="5" class="empty-state">No payments recorded yet.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr><td class="mono fw-600"><?= e($p['payment_number']) ?></td><td><?= e($p['invoice_number'] ?: '—') ?></td><td><?= fmt_date($p['payment_date']) ?></td><td><?= e($p['payment_method']) ?></td><td class="num text-success fw-600"><?= money($p['amount']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
