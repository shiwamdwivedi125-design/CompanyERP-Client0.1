<div class="page-header">
    <div><h1 class="page-title">Quotations</h1><p class="page-subtitle">Create customer proposals, track approvals, and convert to invoices.</p></div>
    <?php if (can('quotations.manage')): ?><a href="/quotations/create" class="btn btn-primary">+ Create Quotation</a><?php endif; ?>
</div>

<div class="card">
    <form method="get" action="/quotations" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Search quotation # or customer..." value="<?= e($filters['q'] ?? '') ?>">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach (['draft','sent','accepted','rejected','expired','converted'] as $st): ?>
                <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
        <a href="/quotations" class="btn btn-outline btn-sm">Reset</a>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Quotation #</th><th>Customer</th><th>Date</th><th>Valid Until</th><th class="num">Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?><tr><td colspan="7" class="empty-state"><strong>No quotations found</strong></td></tr>
            <?php else: foreach ($paged['data'] as $qt): ?>
                <tr>
                    <td><a href="/quotations/<?= (int) $qt['id'] ?>" class="fw-600 mono"><?= e($qt['quotation_number']) ?></a></td>
                    <td><?= e($qt['customer_name']) ?></td>
                    <td><?= fmt_date($qt['quotation_date']) ?></td>
                    <td><?= fmt_date($qt['valid_until']) ?></td>
                    <td class="num fw-600"><?= money($qt['grand_total']) ?></td>
                    <td><?= status_badge((string) $qt['status']) ?></td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="/quotations/<?= (int) $qt['id'] ?>" class="btn btn-outline btn-sm">View</a>
                            <a href="/quotations/<?= (int) $qt['id'] ?>/pdf" class="btn btn-outline btn-sm">PDF</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
