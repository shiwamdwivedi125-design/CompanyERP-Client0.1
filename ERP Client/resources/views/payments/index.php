<div class="page-header">
    <div><h1 class="page-title">Payments</h1><p class="page-subtitle">Track customer receipts, vendor payouts, payment receipts, and refunds.</p></div>
    <?php if (can('payments.manage')): ?><a href="/payments/create" class="btn btn-primary">+ Record Payment</a><?php endif; ?>
</div>

<div class="alert <?= $gateway['configured'] ? 'alert-success' : 'alert-info' ?>">
    <span><strong>Payment Gateway Status:</strong> <?= e($gateway['message']) ?></span>
</div>

<div class="card">
    <form method="get" action="/payments" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Payment #, ref #, txn ID..." value="<?= e($filters['q'] ?? '') ?>">
        <select name="type" class="form-control">
            <option value="">All Types</option>
            <option value="customer" <?= ($filters['type'] ?? '') === 'customer' ? 'selected' : '' ?>>Customer Receipts</option>
            <option value="vendor" <?= ($filters['type'] ?? '') === 'vendor' ? 'selected' : '' ?>>Vendor Payouts</option>
        </select>
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
        <a href="/payments" class="btn btn-outline btn-sm">Reset</a>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Payment #</th><th>Type</th><th>Party / Ref Doc</th><th>Date</th><th>Method</th><th>Bank</th><th class="num">Amount</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?><tr><td colspan="9" class="empty-state"><strong>No payments found</strong></td></tr>
            <?php else: foreach ($paged['data'] as $p): ?>
                <tr>
                    <td><a href="/payments/<?= (int) $p['id'] ?>" class="mono fw-600"><?= e($p['payment_number']) ?></a></td>
                    <td><span class="badge <?= $p['payment_type'] === 'customer' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst((string) $p['payment_type']) ?></span></td>
                    <td>
                        <?= e($p['payment_type'] === 'customer' ? ($p['customer_name'] ?? '—') : ($p['vendor_name'] ?? '—')) ?>
                        <div class="text-muted mono" style="font-size:11.5px;"><?= e($p['invoice_number'] ?? $p['purchase_number'] ?? 'On Account') ?></div>
                    </td>
                    <td><?= fmt_date($p['payment_date']) ?></td>
                    <td><?= e(ucwords(str_replace('_', ' ', (string) $p['payment_method']))) ?></td>
                    <td><?= e($p['bank_name'] ?? 'Cash') ?></td>
                    <td class="num fw-600 <?= $p['payment_type'] === 'customer' ? 'text-success' : 'text-danger' ?>"><?= money($p['amount']) ?></td>
                    <td><?= status_badge((string) $p['status']) ?></td>
                    <td><a href="/payments/<?= (int) $p['id'] ?>/receipt" class="btn btn-outline btn-sm">Receipt PDF</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
