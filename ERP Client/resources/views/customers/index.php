<div class="page-header">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="page-subtitle">Manage client accounts, GSTIN details, credit limits, and receivables.</p>
    </div>
    <?php if (can('customers.manage')): ?>
        <a href="/customers/create" class="btn btn-primary">+ Add Customer</a>
    <?php endif; ?>
</div>

<div class="card">
    <form method="get" action="/customers" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Search name, company, email, code..." value="<?= e($filters['q'] ?? '') ?>">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="archived" <?= ($filters['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
        </select>
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
        <a href="/customers" class="btn btn-outline btn-sm">Reset</a>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Code</th><th>Customer</th><th>Contact</th><th>GSTIN / Category</th>
                    <th class="num">Credit Limit</th><th class="num">Outstanding</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($paged['data'])): ?>
                <tr><td colspan="8" class="empty-state"><strong>No customers found</strong>Add your first customer to start billing.</td></tr>
            <?php else: foreach ($paged['data'] as $c): ?>
                <tr>
                    <td class="mono"><?= e($c['customer_code']) ?></td>
                    <td>
                        <a href="/customers/<?= (int) $c['id'] ?>" class="fw-600"><?= e($c['name']) ?></a>
                        <?php if (!empty($c['company_name'])): ?><div class="text-muted" style="font-size:12px;"><?= e($c['company_name']) ?></div><?php endif; ?>
                    </td>
                    <td><div><?= e($c['email'] ?: '—') ?></div><div class="text-muted" style="font-size:12px;"><?= e($c['phone'] ?: '') ?></div></td>
                    <td><span class="mono"><?= e($c['gstin'] ?: 'N/A') ?></span><div class="text-muted" style="font-size:11.5px;"><?= e($c['category']) ?></div></td>
                    <td class="num"><?= money($c['credit_limit']) ?></td>
                    <td class="num fw-600 <?= (float) $c['outstanding'] > 0 ? 'text-danger' : 'text-success' ?>"><?= money($c['outstanding']) ?></td>
                    <td><?= status_badge((string) $c['status']) ?></td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="/customers/<?= (int) $c['id'] ?>" class="btn btn-outline btn-sm">Profile</a>
                            <?php if (can('customers.manage')): ?>
                                <a href="/customers/<?= (int) $c['id'] ?>/edit" class="btn btn-outline btn-sm">Edit</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
