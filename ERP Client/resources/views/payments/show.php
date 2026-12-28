<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($pay['payment_number']) ?> <?= status_badge((string) $pay['status']) ?></h1>
        <p class="page-subtitle"><?= ucfirst((string) $pay['payment_type']) ?> Payment &bull; <?= fmt_date($pay['payment_date']) ?></p>
    </div>
    <div class="page-actions">
        <a href="/payments/<?= (int) $pay['id'] ?>/receipt" class="btn btn-primary">Download Receipt PDF</a>
        <?php if ($pay['status'] === 'completed' && can('payments.refund')): ?>
            <form method="post" action="/payments/<?= (int) $pay['id'] ?>/refund" data-confirm="Refund this payment and reverse its journal entry?" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="reason" value="Refunded by authorized user">
                <button class="btn btn-danger">Refund &amp; Reverse</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card"><div class="card-body">
    <div class="form-grid">
        <div><strong>Party:</strong> <?= e($pay['payment_type'] === 'customer' ? ($pay['customer_name'] ?? '—') : ($pay['vendor_name'] ?? '—')) ?></div>
        <div><strong>Amount:</strong> <span class="fw-bold" style="font-size:18px;"><?= money($pay['amount']) ?></span></div>
        <div><strong>Method:</strong> <?= e(ucwords(str_replace('_', ' ', (string) $pay['payment_method']))) ?></div>
        <div><strong>Bank Account:</strong> <?= e($pay['bank_name'] ?: 'Cash') ?> <?= $pay['account_last4'] ? '(XXXX' . e($pay['account_last4']) . ')' : '' ?></div>
        <div><strong>Reference #:</strong> <span class="mono"><?= e($pay['reference_number'] ?: '—') ?></span></div>
        <div><strong>Transaction ID:</strong> <span class="mono"><?= e($pay['transaction_id'] ?: '—') ?></span></div>
        <div><strong>Linked Document:</strong>
            <?php if ($pay['invoice_id']): ?><a href="/invoices/<?= (int) $pay['invoice_id'] ?>"><?= e($pay['invoice_number']) ?></a>
            <?php elseif ($pay['purchase_id']): ?><a href="/purchases/<?= (int) $pay['purchase_id'] ?>"><?= e($pay['purchase_number']) ?></a>
            <?php else: ?>On Account<?php endif; ?>
        </div>
        <div><strong>Ledger Entry:</strong> <?php if ($pay['journal_entry_id']): ?><a href="/accounting/journals/<?= (int) $pay['journal_entry_id'] ?>">View Journal Entry &rarr;</a><?php endif; ?></div>
    </div>
</div></div>
