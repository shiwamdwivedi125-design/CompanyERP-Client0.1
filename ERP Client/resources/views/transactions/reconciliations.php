<div class="page-header">
    <div><h1 class="page-title">Bank Reconciliation</h1><p class="page-subtitle">Match ledger bank transactions against bank statement balances.</p></div>
    <a href="/transactions" class="btn btn-outline">&larr; Bank Transactions</a>
</div>

<div class="card">
    <form method="get" action="/transactions/reconciliations" class="filter-bar">
        <select name="bank_account_id" class="form-control" onchange="this.form.submit()">
            <?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $selectedBank && (int) $selectedBank['id'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['account_name']) ?> (Book: <?= money($b['current_balance']) ?>)</option><?php endforeach; ?>
        </select>
    </form>
    <?php if ($selectedBank && can('banking.reconcile')): ?>
    <div class="card-body">
        <form method="post" action="/transactions/reconciliations">
            <?= csrf_field() ?>
            <input type="hidden" name="bank_account_id" value="<?= (int) $selectedBank['id'] ?>">
            <div class="form-grid-3 mb-3">
                <div class="form-group"><label>Statement Date *</label><input type="date" name="statement_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group"><label>Statement Ending Balance *</label><input type="number" step="0.01" name="statement_balance" class="form-control" value="<?= e($selectedBank['current_balance']) ?>" required></div>
                <div class="form-group"><label>Book Balance</label><input type="text" class="form-control" value="<?= money($selectedBank['current_balance']) ?>" disabled></div>
            </div>
            <h3 style="font-size:14px;margin:10px 0;">Unreconciled Bank Transactions (<?= count($unreconciled) ?>)</h3>
            <div class="table-responsive mb-3">
                <table class="erp-table">
                    <thead><tr><th>Match</th><th>Date</th><th>Type</th><th>Description</th><th>Ref</th><th class="num">Amount</th></tr></thead>
                    <tbody>
                    <?php if (empty($unreconciled)): ?><tr><td colspan="6" class="empty-state">All transactions are reconciled!</td></tr>
                    <?php else: foreach ($unreconciled as $u): ?>
                        <tr>
                            <td><input type="checkbox" name="matched_ids[]" value="<?= (int) $u['id'] ?>" checked></td>
                            <td><?= fmt_date($u['txn_date']) ?></td>
                            <td><?= e($u['txn_type']) ?></td>
                            <td><?= e($u['description']) ?></td>
                            <td class="mono"><?= e($u['reference_number'] ?: '—') ?></td>
                            <td class="num fw-600 <?= $u['direction'] === 'in' ? 'text-success' : 'text-danger' ?>"><?= $u['direction'] === 'in' ? '+' : '-' ?><?= money($u['amount']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="form-group"><label>Reconciliation Notes</label><input type="text" name="notes" class="form-control"></div>
            <button type="submit" class="btn btn-primary">Complete Reconciliation</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Reconciliation History</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Bank</th><th class="num">Statement Bal</th><th class="num">Book Bal</th><th class="num">Difference</th><th>Matched</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($history)): ?><tr><td colspan="7" class="empty-state">No reconciliations completed yet.</td></tr>
            <?php else: foreach ($history as $h): ?>
                <tr>
                    <td><?= fmt_date($h['statement_date']) ?></td><td><?= e($h['account_name']) ?></td>
                    <td class="num"><?= money($h['statement_balance']) ?></td><td class="num"><?= money($h['book_balance']) ?></td>
                    <td class="num fw-600 <?= (float) $h['difference'] == 0 ? 'text-success' : 'text-danger' ?>"><?= money($h['difference']) ?></td>
                    <td><?= (int) $h['matched_count'] ?></td>
                    <td><?= status_badge((string) $h['status'] === 'reconciled' ? 'completed' : 'pending') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
