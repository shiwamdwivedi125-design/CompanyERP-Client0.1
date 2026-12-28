<div class="page-header">
    <div><h1 class="page-title">Purchases &amp; Vendor Bills</h1><p class="page-subtitle">Record vendor bills, track input tax credit (ITC), and settle payables.</p></div>
    <?php if (can('purchases.manage')): ?><a href="/purchases/create" class="btn btn-primary">+ New Purchase Bill</a><?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Bill #</th><th>Vendor</th><th>Vendor Inv #</th><th>Date</th><th>Due Date</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?><tr><td colspan="9" class="empty-state">No purchase bills found.</td></tr>
            <?php else: foreach ($paged['data'] as $p): ?>
                <tr>
                    <td><a href="/purchases/<?= (int) $p['id'] ?>" class="mono fw-600"><?= e($p['purchase_number']) ?></a></td>
                    <td><?= e($p['vendor_name']) ?></td>
                    <td class="mono"><?= e($p['vendor_inv_number'] ?: '—') ?></td>
                    <td><?= fmt_date($p['purchase_date']) ?></td>
                    <td><?= fmt_date($p['due_date']) ?></td>
                    <td class="num fw-600"><?= money($p['grand_total']) ?></td>
                    <td class="num text-success"><?= money($p['paid_amount']) ?></td>
                    <td class="num text-danger fw-600"><?= money($p['outstanding_amount']) ?></td>
                    <td><?= status_badge((string) $p['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
