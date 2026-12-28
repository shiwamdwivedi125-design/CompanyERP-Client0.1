<div class="page-header">
    <div><h1 class="page-title">Chart of Accounts</h1><p class="page-subtitle">Structured 5-class double-entry account hierarchy with live posted balances.</p></div>
</div>

<div class="grid-2">
    <div class="card" style="grid-column: span 2;">
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Code</th><th>Account Name</th><th>Category</th><th>Normal Balance</th><th class="num">Total Debits</th><th class="num">Total Credits</th><th class="num">Net Balance</th><th>Type</th></tr></thead>
                <tbody>
                <?php foreach ($accounts as $a): ?>
                    <?php
                    $net = $a['normal_balance'] === 'debit'
                        ? ((float) $a['dr'] - (float) $a['cr'])
                        : ((float) $a['cr'] - (float) $a['dr']);
                    ?>
                    <tr>
                        <td class="mono fw-600"><?= e($a['code']) ?></td>
                        <td class="fw-600"><?= e($a['name']) ?></td>
                        <td><span class="badge badge-primary"><?= ucfirst((string) $a['account_type']) ?></span></td>
                        <td><?= ucfirst((string) $a['normal_balance']) ?></td>
                        <td class="num"><?= money($a['dr']) ?></td>
                        <td class="num"><?= money($a['cr']) ?></td>
                        <td class="num fw-bold"><?= money($net) ?></td>
                        <td><?= (int) $a['is_system'] === 1 ? '<span class="badge badge-dark">System</span>' : '<span class="badge badge-secondary">Custom</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (can('coa.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Add Ledger Account</h2></div>
        <div class="card-body">
            <form method="post" action="/chart-of-accounts">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Account Code *</label><input type="text" name="code" class="form-control mono" required placeholder="5950"></div>
                    <div class="form-group"><label>Account Name *</label><input type="text" name="name" class="form-control" required placeholder="Software Subscriptions"></div>
                    <div class="form-group">
                        <label>Account Category *</label>
                        <select name="account_type" class="form-control">
                            <option value="asset">Asset</option>
                            <option value="liability">Liability</option>
                            <option value="equity">Equity</option>
                            <option value="revenue">Revenue</option>
                            <option value="expense" selected>Expense</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Sub-Type</label><input type="text" name="sub_type" class="form-control" value="operating_expense"></div>
                </div>
                <div class="form-group"><label>Description</label><input type="text" name="description" class="form-control"></div>
                <button type="submit" class="btn btn-primary">Create Account</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
