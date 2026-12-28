<div class="page-header">
    <div><h1 class="page-title">Bank Transactions</h1><p class="page-subtitle">Record deposits, withdrawals, transfers, charges, interest, or import CSV statements.</p></div>
    <a href="/transactions/reconciliations" class="btn btn-primary">Bank Reconciliation &rarr;</a>
</div>

<div class="grid-2">
    <?php if (can('banking.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Record Bank Transaction / Transfer</h2></div>
        <div class="card-body">
            <form method="post" action="/transactions">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Bank Account *</label><select name="bank_account_id" class="form-control" required><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?> (<?= money($b['current_balance']) ?>)</option><?php endforeach; ?></select></div>
                    <div class="form-group">
                        <label>Transaction Type *</label>
                        <select name="txn_type" id="bTxnType" class="form-control" onchange="document.getElementById('toBankWrap').style.display=this.value==='transfer'?'block':'none';">
                            <option value="deposit">Deposit</option>
                            <option value="withdrawal">Withdrawal</option>
                            <option value="transfer">Inter-Bank Transfer</option>
                            <option value="bank_charges">Bank Charges</option>
                            <option value="interest">Interest Earned</option>
                        </select>
                    </div>
                    <div class="form-group" id="toBankWrap" style="display:none;"><label>Destination Bank *</label><select name="counter_bank_id" class="form-control"><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="txn_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
                    <div class="form-group"><label>Reference #</label><input type="text" name="reference_number" class="form-control"></div>
                </div>
                <div class="form-group"><label>Description *</label><input type="text" name="description" class="form-control" required></div>
                <button type="submit" class="btn btn-primary">Post Transaction</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if (can('banking.reconcile')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Import Bank Statement (CSV)</h2></div>
        <div class="card-body">
            <form method="post" action="/transactions/import-csv" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="form-group"><label>Target Bank Account *</label><select name="bank_account_id" class="form-control" required><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>CSV File (Columns: date, description, amount or debit/credit, reference) *</label><input type="file" name="csv_file" class="form-control" accept=".csv" required></div>
                <button type="submit" class="btn btn-dark">Import CSV Statement</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <form method="get" action="/transactions" class="filter-bar">
        <select name="bank_account_id" class="form-control"><option value="">All Banks</option><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (int) ($filters['bank_account_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['account_name']) ?></option><?php endforeach; ?></select>
        <select name="txn_type" class="form-control"><option value="">All Types</option><?php foreach (['deposit','withdrawal','transfer','bank_charges','interest','refund'] as $t): ?><option value="<?= $t ?>" <?= ($filters['txn_type'] ?? '') === $t ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach; ?></select>
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Bank</th><th>Type</th><th>Description</th><th>Ref</th><th class="num">Amount</th><th class="num">Balance After</th><th>Reconciled</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?><tr><td colspan="8" class="empty-state">No bank transactions yet.</td></tr>
            <?php else: foreach ($paged['data'] as $tx): ?>
                <tr>
                    <td><?= fmt_date($tx['txn_date']) ?></td>
                    <td><?= e($tx['bank_name']) ?></td>
                    <td><span class="badge badge-info"><?= e(ucwords(str_replace('_',' ',$tx['txn_type']))) ?></span></td>
                    <td><?= e($tx['description']) ?></td>
                    <td class="mono"><?= e($tx['reference_number'] ?: '—') ?></td>
                    <td class="num fw-600 <?= $tx['direction'] === 'in' ? 'text-success' : 'text-danger' ?>"><?= $tx['direction'] === 'in' ? '+' : '-' ?><?= money($tx['amount']) ?></td>
                    <td class="num"><?= $tx['balance_after'] !== null ? money($tx['balance_after']) : '—' ?></td>
                    <td><?= (int) $tx['is_reconciled'] === 1 ? '<span class="badge badge-success">Matched</span>' : '<span class="badge badge-secondary">Pending</span>' ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
