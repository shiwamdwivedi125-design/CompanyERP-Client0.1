<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($customer['name']) ?> <span class="mono text-muted" style="font-size:15px;">(<?= e($customer['customer_code']) ?>)</span></h1>
        <p class="page-subtitle"><?= e($customer['company_name'] ?: 'Individual Customer') ?> &bull; GSTIN: <?= e($customer['gstin'] ?: 'Not Provided') ?></p>
    </div>
    <div class="page-actions">
        <?php if (can('invoices.create')): ?>
            <a href="/invoices/create?customer_id=<?= (int) $customer['id'] ?>" class="btn btn-primary">+ Create Invoice</a>
        <?php endif; ?>
        <?php if (can('customers.manage')): ?>
            <a href="/customers/<?= (int) $customer['id'] ?>/edit" class="btn btn-outline">Edit</a>
            <?php if ($customer['status'] !== 'archived'): ?>
            <form method="post" action="/customers/<?= (int) $customer['id'] ?>/archive" data-confirm="Archive this customer? Financial records remain intact." style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger">Archive</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4 mb-3">
    <div class="kpi-card"><div class="kpi-label">Total Billed</div><div class="kpi-value"><?= money($totalBilled) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Outstanding Balance</div><div class="kpi-value <?= (float) $outstanding > 0 ? 'text-danger' : 'text-success' ?>"><?= money($outstanding) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Credit Limit</div><div class="kpi-value"><?= money($customer['credit_limit']) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Payment Terms</div><div class="kpi-value"><?= (int) $customer['payment_terms_days'] ?> Days</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Customer Profile</h2><?= status_badge((string) $customer['status']) ?></div>
        <div class="card-body">
            <div><strong>Email:</strong> <?= e($customer['email'] ?: '—') ?></div>
            <div><strong>Phone:</strong> <?= e($customer['phone'] ?: '—') ?></div>
            <div><strong>Address:</strong> <?= e(trim(($customer['address_line1'] ?? '') . ', ' . ($customer['city'] ?? '') . ', ' . ($customer['state'] ?? '') . ' ' . ($customer['postal_code'] ?? ''), ', ')) ?: '—' ?></div>
            <div><strong>Category:</strong> <?= e($customer['category']) ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Quotations (<?= count($quotations) ?>)</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Quote #</th><th>Date</th><th class="num">Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($quotations)): ?>
                    <tr><td colspan="4" class="empty-state">No quotations yet.</td></tr>
                <?php else: foreach ($quotations as $q): ?>
                    <tr>
                        <td><a href="/quotations/<?= (int) $q['id'] ?>"><?= e($q['quotation_number']) ?></a></td>
                        <td><?= fmt_date($q['quotation_date']) ?></td>
                        <td class="num"><?= money($q['grand_total']) ?></td>
                        <td><?= status_badge((string) $q['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Invoices (<?= count($invoices) ?>)</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Invoice #</th><th>Date</th><th>Due Date</th><th class="num">Grand Total</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($invoices)): ?>
                <tr><td colspan="7" class="empty-state">No invoices for this customer.</td></tr>
            <?php else: foreach ($invoices as $inv): ?>
                <tr>
                    <td><a href="/invoices/<?= (int) $inv['id'] ?>" class="fw-600"><?= e($inv['invoice_number']) ?></a></td>
                    <td><?= fmt_date($inv['invoice_date']) ?></td>
                    <td><?= fmt_date($inv['due_date']) ?></td>
                    <td class="num"><?= money($inv['grand_total']) ?></td>
                    <td class="num text-success"><?= money($inv['paid_amount']) ?></td>
                    <td class="num fw-600 text-danger"><?= money($inv['outstanding_amount']) ?></td>
                    <td><?= status_badge((string) $inv['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Payment History</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="5" class="empty-state">No payments recorded.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td><a href="/payments/<?= (int) $p['id'] ?>"><?= e($p['payment_number']) ?></a></td>
                        <td><?= fmt_date($p['payment_date']) ?></td>
                        <td><?= e($p['payment_method']) ?></td>
                        <td class="num text-success fw-600"><?= money($p['amount']) ?></td>
                        <td><?= status_badge((string) $p['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Customer AR Ledger (Account 1200)</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Date</th><th>JE #</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
                <tbody>
                <?php if (empty($ledger)): ?>
                    <tr><td colspan="5" class="empty-state">No posted ledger movements yet.</td></tr>
                <?php else: foreach ($ledger as $l): ?>
                    <tr>
                        <td><?= fmt_date($l['entry_date']) ?></td>
                        <td class="mono"><?= e($l['entry_number']) ?></td>
                        <td><?= e($l['description']) ?></td>
                        <td class="num"><?= (float) $l['debit'] > 0 ? money($l['debit']) : '—' ?></td>
                        <td class="num text-success"><?= (float) $l['credit'] > 0 ? money($l['credit']) : '—' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
