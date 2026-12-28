<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($pur['purchase_number']) ?> <?= status_badge((string) $pur['status']) ?></h1>
        <p class="page-subtitle">Vendor: <a href="/vendors/<?= (int) $pur['vendor_id'] ?>"><?= e($pur['vendor_name']) ?></a> &bull; Due: <?= fmt_date($pur['due_date']) ?></p>
    </div>
    <?php if (!empty($pur['journal_entry_id'])): ?>
        <a href="/accounting/journals/<?= (int) $pur['journal_entry_id'] ?>" class="btn btn-outline">View Journal Entry</a>
    <?php endif; ?>
</div>

<div class="doc-sheet mb-3">
    <table class="erp-table">
        <thead><tr><th>#</th><th>Description</th><th>HSN</th><th class="num">Qty</th><th class="num">Unit Price</th><th class="num">Tax</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td><td><?= e($it['description']) ?></td><td class="mono"><?= e($it['hsn_sac_code'] ?: '—') ?></td>
                <td class="num"><?= number_format((float) $it['quantity'], 2) ?></td><td class="num"><?= money($it['unit_price']) ?></td>
                <td class="num"><?= money($it['tax_amount']) ?></td><td class="num fw-600"><?= money($it['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="doc-totals">
        <div class="doc-total-row"><span>Taxable</span><span><?= money($pur['taxable_amount']) ?></span></div>
        <div class="doc-total-row"><span>Input Tax</span><span><?= money($pur['tax_amount']) ?></span></div>
        <div class="doc-total-row grand"><span>Bill Total</span><span><?= money($pur['grand_total']) ?></span></div>
        <div class="doc-total-row text-success fw-600"><span>Paid</span><span><?= money($pur['paid_amount']) ?></span></div>
        <div class="doc-total-row text-danger fw-bold"><span>Outstanding Payable</span><span><?= money($pur['outstanding_amount']) ?></span></div>
    </div>
</div>

<div class="grid-2">
    <?php if ((float) $pur['outstanding_amount'] > 0 && can('payments.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Record Vendor Payment</h2></div>
        <div class="card-body">
            <form method="post" action="/purchases/<?= (int) $pur['id'] ?>/payment">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Amount *</label><input type="number" step="0.01" min="0.01" max="<?= e($pur['outstanding_amount']) ?>" name="amount" class="form-control" value="<?= e($pur['outstanding_amount']) ?>" required></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group"><label>Method</label><select name="payment_method" class="form-control"><option value="bank_transfer">Bank Transfer</option><option value="cheque">Cheque</option><option value="upi">UPI</option><option value="cash">Cash</option></select></div>
                    <div class="form-group"><label>Bank</label><select name="bank_account_id" class="form-control"><?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Reference #</label><input type="text" name="reference_number" class="form-control"></div>
                <button type="submit" class="btn btn-success">Pay Vendor</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ((float) $pur['outstanding_amount'] > 0 && can('purchases.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Issue Debit Note (Purchase Return)</h2></div>
        <div class="card-body">
            <form method="post" action="/purchases/<?= (int) $pur['id'] ?>/debit-note">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Subtotal *</label><input type="number" step="0.01" min="0.01" name="subtotal" class="form-control" required></div>
                    <div class="form-group"><label>Tax %</label><input type="number" step="0.01" min="0" name="tax_rate" class="form-control" value="0"></div>
                </div>
                <div class="form-group"><label>Reason *</label><input type="text" name="reason" class="form-control" required></div>
                <button type="submit" class="btn btn-dark">Post Debit Note</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
