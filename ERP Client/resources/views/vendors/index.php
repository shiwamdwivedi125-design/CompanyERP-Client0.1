<div class="page-header">
    <div>
        <h1 class="page-title">Vendors &amp; Suppliers</h1>
        <p class="page-subtitle">Manage supplier profiles, GSTINs, purchases, and outstanding payables.</p>
    </div>
    <?php if (can('vendors.manage')): ?>
        <a href="/vendors/create" class="btn btn-primary">+ Add Vendor</a>
    <?php endif; ?>
</div>

<div class="card">
    <form method="get" action="/vendors" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Search vendor name, company, code..." value="<?= e($filters['q'] ?? '') ?>">
        <button type="submit" class="btn btn-dark btn-sm">Search</button>
        <a href="/vendors" class="btn btn-outline btn-sm">Reset</a>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Vendor</th><th>Contact</th><th>GSTIN</th><th class="num">Outstanding Payable</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?>
                <tr><td colspan="7" class="empty-state"><strong>No vendors found</strong>Add a supplier to track purchases &amp; payables.</td></tr>
            <?php else: foreach ($paged['data'] as $v): ?>
                <tr>
                    <td class="mono"><?= e($v['vendor_code']) ?></td>
                    <td>
                        <a href="/vendors/<?= (int) $v['id'] ?>" class="fw-600"><?= e($v['name']) ?></a>
                        <?php if (!empty($v['company_name'])): ?><div class="text-muted" style="font-size:12px;"><?= e($v['company_name']) ?></div><?php endif; ?>
                    </td>
                    <td><div><?= e($v['email'] ?: '—') ?></div><div class="text-muted" style="font-size:12px;"><?= e($v['phone'] ?: '') ?></div></td>
                    <td class="mono"><?= e($v['gstin'] ?: 'N/A') ?></td>
                    <td class="num fw-600 <?= (float) $v['payable'] > 0 ? 'text-danger' : 'text-success' ?>"><?= money($v['payable']) ?></td>
                    <td><?= status_badge((string) $v['status']) ?></td>
                    <td>
                        <a href="/vendors/<?= (int) $v['id'] ?>" class="btn btn-outline btn-sm">Ledger</a>
                        <?php if (can('vendors.manage')): ?><a href="/vendors/<?= (int) $v['id'] ?>/edit" class="btn btn-outline btn-sm">Edit</a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
