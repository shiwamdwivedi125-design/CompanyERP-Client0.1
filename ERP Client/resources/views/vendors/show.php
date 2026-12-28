<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($vendor['name']) ?> <span class="mono text-muted" style="font-size:15px;">(<?= e($vendor['vendor_code']) ?>)</span></h1>
        <p class="page-subtitle"><?= e($vendor['company_name'] ?: 'Supplier') ?> &bull; GSTIN: <?= e($vendor['gstin'] ?: 'N/A') ?></p>
    </div>
    <div class="page-actions">
        <?php if (can('purchases.manage')): ?><a href="/purchases/create?vendor_id=<?= (int) $vendor['id'] ?>" class="btn btn-primary">+ New Purchase Bill</a><?php endif; ?>
        <?php if (can('vendors.manage')): ?><a href="/vendors/<?= (int) $vendor['id'] ?>/edit" class="btn btn-outline">Edit</a><?php endif; ?>
    </div>
</div>

<div class="grid-3 mb-3">
    <div class="kpi-card"><div class="kpi-label">Outstanding Payable</div><div class="kpi-value text-danger"><?= money($payable) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Purchase Bills</div><div class="kpi-value"><?= count($purchases) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Payments Made</div><div class="kpi-value"><?= count($payments) ?></div></div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Purchase History</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Bill #</th><th>Vendor Inv #</th><th>Date</th><th>Due Date</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($purchases)): ?><tr><td colspan="8" class="empty-state">No purchases recorded.</td></tr>
            <?php else: foreach ($purchases as $p): ?>
                <tr>
                    <td><a href="/purchases/<?= (int) $p['id'] ?>" class="fw-600"><?= e($p['purchase_number']) ?></a></td>
                    <td class="mono"><?= e($p['vendor_inv_number'] ?: '—') ?></td>
                    <td><?= fmt_date($p['purchase_date']) ?></td>
                    <td><?= fmt_date($p['due_date']) ?></td>
                    <td class="num"><?= money($p['grand_total']) ?></td>
                    <td class="num text-success"><?= money($p['paid_amount']) ?></td>
                    <td class="num text-danger fw-600"><?= money($p['outstanding_amount']) ?></td>
                    <td><?= status_badge((string) $p['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Payments Made</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?><tr><td colspan="4" class="empty-state">No payments made yet.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr><td><a href="/payments/<?= (int) $p['id'] ?>"><?= e($p['payment_number']) ?></a></td><td><?= fmt_date($p['payment_date']) ?></td><td><?= e($p['payment_method']) ?></td><td class="num fw-600"><?= money($p['amount']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Vendor AP Ledger (Account 2000)</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Date</th><th>JE #</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
                <tbody>
                <?php if (empty($ledger)): ?><tr><td colspan="5" class="empty-state">No AP entries yet.</td></tr>
                <?php else: foreach ($ledger as $l): ?>
                    <tr><td><?= fmt_date($l['entry_date']) ?></td><td class="mono"><?= e($l['entry_number']) ?></td><td><?= e($l['description']) ?></td><td class="num"><?= (float) $l['debit'] > 0 ? money($l['debit']) : '—' ?></td><td class="num"><?= (float) $l['credit'] > 0 ? money($l['credit']) : '—' ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
