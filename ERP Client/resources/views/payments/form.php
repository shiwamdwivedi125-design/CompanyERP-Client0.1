<div class="page-header">
    <div><h1 class="page-title">Record Payment</h1><p class="page-subtitle">Automatically updates invoice/bill outstanding balance, bank balance, and double-entry ledger.</p></div>
    <a href="/payments" class="btn btn-outline">&larr; Back</a>
</div>

<div class="card"><div class="card-body">
    <form method="post" action="/payments">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label>Payment Type *</label>
                <select name="payment_type" id="payTypeSel" class="form-control" onchange="togglePayType()">
                    <option value="customer" <?= ($type ?? 'customer') === 'customer' ? 'selected' : '' ?>>Customer Payment (Incoming)</option>
                    <option value="vendor" <?= ($type ?? '') === 'vendor' ? 'selected' : '' ?>>Vendor Payment (Outgoing)</option>
                </select>
            </div>
            <div class="form-group"><label>Payment Date *</label><input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        </div>

        <div id="custPayFields" class="form-grid">
            <div class="form-group">
                <label>Customer</label>
                <select name="customer_id" class="form-control">
                    <option value="">-- Auto from Invoice or Select --</option>
                    <?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Against Open Invoice</label>
                <select name="invoice_id" id="invSelect" class="form-control" onchange="const opt=this.selectedOptions[0];if(opt&&opt.dataset.amt)document.getElementById('payAmtInput').value=opt.dataset.amt;">
                    <option value="">-- Select Open Invoice --</option>
                    <?php foreach ($invoices as $i): ?><option value="<?= (int) $i['id'] ?>" data-amt="<?= e($i['outstanding_amount']) ?>"><?= e($i['invoice_number']) ?> (Due: <?= money($i['outstanding_amount']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="vendPayFields" class="form-grid" style="display:none;">
            <div class="form-group">
                <label>Vendor</label>
                <select name="vendor_id" class="form-control">
                    <option value="">-- Auto from Bill or Select --</option>
                    <?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= e($v['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Against Open Purchase Bill</label>
                <select name="purchase_id" class="form-control" onchange="const opt=this.selectedOptions[0];if(opt&&opt.dataset.amt)document.getElementById('payAmtInput').value=opt.dataset.amt;">
                    <option value="">-- Select Open Purchase --</option>
                    <?php foreach ($purchases as $p): ?><option value="<?= (int) $p['id'] ?>" data-amt="<?= e($p['outstanding_amount']) ?>"><?= e($p['purchase_number']) ?> (Due: <?= money($p['outstanding_amount']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group"><label>Amount *</label><input type="number" step="0.01" min="0.01" name="amount" id="payAmtInput" class="form-control" required></div>
            <div class="form-group">
                <label>Payment Method *</label>
                <select name="payment_method" class="form-control">
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="upi">UPI</option>
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="cheque">Cheque</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label>Bank Account</label>
                <select name="bank_account_id" class="form-control">
                    <?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?> (XXXX<?= e($b['account_last4']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Reference Number</label><input type="text" name="reference_number" class="form-control"></div>
            <div class="form-group"><label>Transaction ID</label><input type="text" name="transaction_id" class="form-control"></div>
        </div>
        <div class="form-group"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div>
        <button type="submit" class="btn btn-success">Record Payment &amp; Post Ledger</button>
    </form>
</div></div>
<script>
function togglePayType(){
    const t = document.getElementById('payTypeSel').value;
    document.getElementById('custPayFields').style.display = t === 'customer' ? 'grid' : 'none';
    document.getElementById('vendPayFields').style.display = t === 'vendor' ? 'grid' : 'none';
}
togglePayType();
</script>
