<div class="page-header">
    <div><h1 class="page-title">Expense Management</h1><p class="page-subtitle">Submit operational expenses, upload receipts, and enforce approval before GL posting.</p></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Monthly Expense Breakdown (Approved)</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Category</th><th class="num">Total Approved</th></tr></thead>
                <tbody>
                <?php foreach ($catSummary as $cs): ?>
                    <tr><td><?= e($cs['name']) ?></td><td class="num fw-600"><?= money($cs['total']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (can('expenses.create')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Record New Expense</h2></div>
        <div class="card-body">
            <form method="post" action="/expenses" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Category *</label><select name="category_id" class="form-control" required><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Expense Date *</label><input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
                    <div class="form-group"><label>Tax Amount</label><input type="number" step="0.01" min="0" name="tax_amount" class="form-control" value="0.00"></div>
                    <div class="form-group"><label>Paid From Bank</label><select name="bank_account_id" class="form-control"><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Vendor (Optional)</label><select name="vendor_id" class="form-control"><option value="">None</option><?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= e($v['name']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Description *</label><input type="text" name="description" class="form-control" required placeholder="e.g., Monthly office rent"></div>
                <div class="form-grid">
                    <div class="form-group"><label>Payment Method</label><select name="payment_method" class="form-control"><option value="bank_transfer">Bank Transfer</option><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option></select></div>
                    <div class="form-group"><label>Receipt Upload (PDF/Image)</label><input type="file" name="receipt" class="form-control"></div>
                </div>
                <?php if (can('expenses.approve')): ?>
                    <div class="form-group"><label style="display:flex;gap:8px;align-items:center;"><input type="checkbox" name="approve_now" value="1" checked> Approve &amp; post to General Ledger immediately</label></div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary">Submit Expense</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <form method="get" action="/expenses" class="filter-bar">
        <select name="status" class="form-control">
            <option value="">All Statuses</option>
            <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="approved" <?= ($filters['status'] ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
        <select name="category_id" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Expense #</th><th>Date</th><th>Category</th><th>Description</th><th class="num">Total</th><th>Status</th><th>Receipt</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?><tr><td colspan="8" class="empty-state">No expenses found.</td></tr>
            <?php else: foreach ($paged['data'] as $e): ?>
                <tr>
                    <td class="mono fw-600"><?= e($e['expense_number']) ?></td>
                    <td><?= fmt_date($e['expense_date']) ?></td>
                    <td><?= e($e['category_name']) ?></td>
                    <td><?= e($e['description']) ?></td>
                    <td class="num fw-600"><?= money($e['total_amount']) ?></td>
                    <td><?= status_badge((string) $e['status']) ?></td>
                    <td><?php if ($e['receipt_path']): ?><a href="/expenses/<?= (int) $e['id'] ?>/receipt" target="_blank" class="btn btn-outline btn-sm">View</a><?php else: ?>—<?php endif; ?></td>
                    <td>
                        <?php if ($e['status'] === 'pending' && can('expenses.approve')): ?>
                            <div class="d-flex gap-2">
                                <form method="post" action="/expenses/<?= (int) $e['id'] ?>/approve" style="margin:0;"><?= csrf_field() ?><button class="btn btn-success btn-sm">Approve</button></form>
                                <form method="post" action="/expenses/<?= (int) $e['id'] ?>/reject" style="margin:0;"><?= csrf_field() ?><button class="btn btn-danger btn-sm">Reject</button></form>
                            </div>
                        <?php elseif ($e['journal_entry_id']): ?>
                            <a href="/accounting/journals/<?= (int) $e['journal_entry_id'] ?>" class="btn btn-outline btn-sm">JE</a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
