<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($entry['entry_number']) ?> <?= status_badge((string) $entry['status']) ?></h1>
        <p class="page-subtitle">Date: <?= fmt_date($entry['entry_date']) ?> &bull; Source: <?= e($entry['reference_type'] ?: 'manual') ?></p>
    </div>
    <div class="page-actions">
        <a href="/accounting" class="btn btn-outline">&larr; Back to Ledger</a>
        <?php if ($entry['status'] === 'posted' && can('accounting.reverse')): ?>
            <form method="post" action="/accounting/journals/<?= (int) $entry['id'] ?>/reverse" data-confirm="Post a reversing entry for <?= e($entry['entry_number']) ?>? Original entry will remain in audit history." style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="reason" value="Authorized accounting reversal">
                <button class="btn btn-danger">Reverse Journal Entry</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title"><?= e($entry['description']) ?></h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Account Code</th><th>Account Name</th><th>Type</th><th>Line Description</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $l): ?>
                <tr>
                    <td class="mono fw-600"><?= e($l['account_code']) ?></td>
                    <td><?= e($l['account_name']) ?></td>
                    <td><?= ucfirst((string) $l['account_type']) ?></td>
                    <td><?= e($l['description']) ?></td>
                    <td class="num fw-600"><?= (float) $l['debit'] > 0 ? money($l['debit']) : '—' ?></td>
                    <td class="num fw-600"><?= (float) $l['credit'] > 0 ? money($l['credit']) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="4">TOTAL (MUST BE EQUAL)</td><td class="num"><?= money($entry['total_debit']) ?></td><td class="num"><?= money($entry['total_credit']) ?></td></tr></tfoot>
        </table>
    </div>
</div>
