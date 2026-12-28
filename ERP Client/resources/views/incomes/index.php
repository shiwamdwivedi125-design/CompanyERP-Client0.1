<div class="page-header">
    <div><h1 class="page-title">Other Business Income</h1><p class="page-subtitle">Record non-invoice business income with automatic double-entry posting.</p></div>
    <div class="kpi-card" style="padding:10px 18px;margin:0;"><span class="kpi-label">Total Recorded</span> <strong style="font-size:18px;margin-left:8px;" class="text-success"><?= money($totalIncome) ?></strong></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Income History</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Income #</th><th>Date</th><th>Category</th><th>Description</th><th class="num">Total</th></tr></thead>
                <tbody>
                <?php if (empty($paged['data'])): ?><tr><td colspan="5" class="empty-state">No income entries recorded.</td></tr>
                <?php else: foreach ($paged['data'] as $inc): ?>
                    <tr>
                        <td class="mono fw-600"><?= e($inc['income_number']) ?></td>
                        <td><?= fmt_date($inc['income_date']) ?></td>
                        <td><span class="badge badge-info"><?= e($inc['category']) ?></span></td>
                        <td><?= e($inc['description']) ?></td>
                        <td class="num fw-600 text-success"><?= money($inc['total_amount']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
    </div>

    <?php if (can('income.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Record Business Income</h2></div>
        <div class="card-body">
            <form method="post" action="/incomes" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Date *</label><input type="date" name="income_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Category *</label><input type="text" name="category" class="form-control" value="Consulting Rebate" required></div>
                    <div class="form-group"><label>Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
                    <div class="form-group"><label>Tax Amount</label><input type="number" step="0.01" min="0" name="tax_amount" class="form-control" value="0.00"></div>
                    <div class="form-group"><label>Deposit Bank</label><select name="bank_account_id" class="form-control"><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Income Account</label><select name="ledger_account_id" class="form-control"><?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['code'] . ' — ' . $a['name']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Description *</label><input type="text" name="description" class="form-control" required></div>
                <div class="form-grid">
                    <div class="form-group"><label>Payment Method</label><select name="payment_method" class="form-control"><option value="bank_transfer">Bank Transfer</option><option value="upi">UPI</option><option value="cash">Cash</option></select></div>
                    <div class="form-group"><label>Supporting Document (PDF/PNG/JPG)</label><input type="file" name="document" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-success">Save &amp; Post Income</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
