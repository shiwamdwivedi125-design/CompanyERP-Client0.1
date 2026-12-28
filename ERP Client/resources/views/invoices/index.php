<div class="page-header">
    <div><h1 class="page-title">Invoices</h1><p class="page-subtitle">Manage billing, partial payments, overdue reminders, and ledger posting.</p></div>
    <?php if (can('invoices.create')): ?><a href="/invoices/create" class="btn btn-primary">+ Create Invoice</a><?php endif; ?>
</div>

<div class="card">
    <form method="get" action="/invoices" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Invoice # or customer..." value="<?= e($filters['q'] ?? '') ?>">
        <select name="customer_id" class="form-control">
            <option value="">All Customers</option>
            <?php foreach ($customers as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) ($filters['custId'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <?php foreach (['draft','sent','partially_paid','paid','overdue','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="from" class="form-control" value="<?= e($filters['from'] ?? '') ?>" title="From date">
        <input type="date" name="to" class="form-control" value="<?= e($filters['to'] ?? '') ?>" title="To date">
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
        <a href="/invoices" class="btn btn-outline btn-sm">Reset</a>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Invoice #</th><th>Customer</th><th>Date</th><th>Due Date</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?>
                <tr><td colspan="9" class="empty-state"><strong>No invoices match your filters</strong>Create a new invoice to get started.</td></tr>
            <?php else: foreach ($paged['data'] as $inv): ?>
                <tr>
                    <td><a href="/invoices/<?= (int) $inv['id'] ?>" class="mono fw-600"><?= e($inv['invoice_number']) ?></a></td>
                    <td><?= e($inv['customer_name']) ?><?php if ($inv['company_name']): ?><div class="text-muted" style="font-size:11.5px;"><?= e($inv['company_name']) ?></div><?php endif; ?></td>
                    <td><?= fmt_date($inv['invoice_date']) ?></td>
                    <td><?= fmt_date($inv['due_date']) ?></td>
                    <td class="num fw-600"><?= money($inv['grand_total']) ?></td>
                    <td class="num text-success"><?= money($inv['paid_amount']) ?></td>
                    <td class="num fw-600 <?= (float) $inv['outstanding_amount'] > 0 ? 'text-danger' : 'text-success' ?>"><?= money($inv['outstanding_amount']) ?></td>
                    <td><?= status_badge((string) $inv['status']) ?></td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="/invoices/<?= (int) $inv['id'] ?>" class="btn btn-outline btn-sm">View</a>
                            <a href="/invoices/<?= (int) $inv['id'] ?>/pdf" class="btn btn-outline btn-sm">PDF</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
