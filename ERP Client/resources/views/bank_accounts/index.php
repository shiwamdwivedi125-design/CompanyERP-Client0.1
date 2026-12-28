<div class="page-header">
    <div><h1 class="page-title">Bank Accounts</h1><p class="page-subtitle">Encrypted account identifiers with strict masking for unauthorized roles.</p></div>
    <div class="kpi-card" style="padding:10px 18px;margin:0;"><span class="kpi-label">Total Bank Balance</span> <strong style="font-size:18px;margin-left:8px;"><?= money($totalBalance) ?></strong></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Active Accounts</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Account</th><th>Bank &amp; IFSC</th><th>Account #</th><th>GL Code</th><th class="num">Balance</th></tr></thead>
                <tbody>
                <?php foreach ($accounts as $b): ?>
                    <?php
                    $displayNo = \App\Support\Security::maskAccount($b['account_last4']);
                    if (can('banking.unmask') && !empty($b['account_number_enc']) && isset($_GET['reveal']) && (int) $_GET['reveal'] === (int) $b['id']) {
                        $displayNo = \App\Support\Security::decrypt($b['account_number_enc']) ?: $displayNo;
                    }
                    ?>
                    <tr>
                        <td class="fw-600"><?= e($b['account_name']) ?> <div class="text-muted" style="font-size:11px;"><?= ucfirst((string) $b['account_type']) ?></div></td>
                        <td><?= e($b['bank_name']) ?><div class="mono text-muted" style="font-size:11px;"><?= e($b['ifsc_swift'] ?: '') ?></div></td>
                        <td class="mono">
                            <?= e($displayNo) ?>
                            <?php if (can('banking.unmask') && (!isset($_GET['reveal']) || (int) $_GET['reveal'] !== (int) $b['id'])): ?>
                                <a href="?reveal=<?= (int) $b['id'] ?>" style="font-size:11px;margin-left:4px;">Reveal</a>
                            <?php endif; ?>
                        </td>
                        <td class="mono"><?= e($b['ledger_code']) ?></td>
                        <td class="num fw-bold"><?= money($b['current_balance']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (can('banking.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Add Bank Account</h2></div>
        <div class="card-body">
            <form method="post" action="/bank-accounts">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Account Title *</label><input type="text" name="account_name" class="form-control" required placeholder="HDFC Operating"></div>
                    <div class="form-group"><label>Bank Name *</label><input type="text" name="bank_name" class="form-control" required placeholder="HDFC Bank"></div>
                    <div class="form-group"><label>Account Number *</label><input type="text" name="account_number" class="form-control mono" required></div>
                    <div class="form-group"><label>IFSC / SWIFT</label><input type="text" name="ifsc_swift" class="form-control mono"></div>
                    <div class="form-group"><label>Account Type</label><select name="account_type" class="form-control"><option value="current">Current</option><option value="savings">Savings</option><option value="overdraft">Overdraft</option></select></div>
                    <div class="form-group"><label>Opening Balance</label><input type="number" step="0.01" min="0" name="opening_balance" class="form-control" value="0.00"></div>
                </div>
                <button type="submit" class="btn btn-primary">Create Bank Account</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
