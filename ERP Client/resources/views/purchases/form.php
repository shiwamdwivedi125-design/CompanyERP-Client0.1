<div class="page-header">
    <div><h1 class="page-title">New Purchase Bill</h1><p class="page-subtitle">Automatically posts Purchases/COGS, Input Tax Credit (ITC), and Accounts Payable.</p></div>
    <a href="/purchases" class="btn btn-outline">&larr; Back</a>
</div>

<form method="post" action="/purchases">
    <?= csrf_field() ?>
    <div class="card"><div class="card-body">
        <div class="form-grid-3">
            <div class="form-group">
                <label>Vendor *</label>
                <select name="vendor_id" class="form-control" required>
                    <option value="">-- Select Vendor --</option>
                    <?php $selV = (int) ($_GET['vendor_id'] ?? 0); ?>
                    <?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>" <?= $selV === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Vendor Invoice #</label><input type="text" name="vendor_inv_number" class="form-control mono"></div>
            <div class="form-group"><label>Purchase Date *</label><input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group"><label>Due Date *</label><input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required></div>
            <div class="form-group"><label>Header Discount</label><input type="number" step="0.01" min="0" name="discount_amount" id="docDiscountInput" class="form-control" value="0.00"></div>
            <div class="form-group" style="display:flex;align-items:center;padding-top:22px;">
                <label style="display:flex;align-items:center;gap:8px;margin:0;"><input type="checkbox" name="is_interstate" value="1" id="isInterstateCheck"> Inter-state Purchase (IGST)</label>
            </div>
        </div>
    </div></div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Purchase Line Items</h2><button type="button" id="addLineRowBtn" class="btn btn-outline btn-sm">+ Add Line</button></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table" id="lineItemsTable">
                <thead><tr><th>Catalog</th><th>Description *</th><th>HSN</th><th>Qty</th><th>Unit Cost</th><th>Disc</th><th>Tax</th><th class="num">Total</th><th></th></tr></thead>
                <tbody>
                    <tr>
                        <td><select name="item_product_id[]" class="form-control li-product"><option value="">Custom</option><?php foreach ($products as $pr): ?><option value="<?= (int) $pr['id'] ?>" data-name="<?= e($pr['name']) ?>" data-hsn="<?= e($pr['hsn_sac_code']) ?>" data-price="<?= e($pr['cost_price']) ?>" data-tax="<?= e($pr['tax_rate_id']) ?>"><?= e($pr['name']) ?></option><?php endforeach; ?></select></td>
                        <td><input type="text" name="item_description[]" class="form-control li-desc" required></td>
                        <td><input type="text" name="item_hsn[]" class="form-control li-hsn mono" style="width:90px;"></td>
                        <td><input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control li-qty" value="1" style="width:80px;" required></td>
                        <td><input type="number" step="0.01" min="0" name="item_price[]" class="form-control li-price" value="0.00" style="width:110px;" required></td>
                        <td><input type="number" step="0.01" min="0" name="item_discount[]" class="form-control li-disc" value="0.00" style="width:90px;"></td>
                        <td><select name="item_tax_rate_id[]" class="form-control li-tax"><option value="" data-rate="0">0%</option><?php foreach ($taxRates as $tr): ?><option value="<?= (int) $tr['id'] ?>" data-rate="<?= e($tr['rate']) ?>"><?= e($tr['name']) ?></option><?php endforeach; ?></select></td>
                        <td class="num fw-600 li-total">0.00</td>
                        <td><button type="button" class="btn btn-outline btn-sm li-remove">&times;</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-body">
            <div class="grid-2">
                <div class="form-group"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div>
                <div class="doc-totals">
                    <div class="doc-total-row"><span>Subtotal</span><strong id="prevSubtotal">0.00</strong></div>
                    <div class="doc-total-row"><span>Taxable</span><strong id="prevTaxable">0.00</strong></div>
                    <div class="doc-total-row"><span>Input Tax</span><strong id="prevTax">0.00</strong></div>
                    <div class="doc-total-row grand"><span>Bill Total</span><span id="prevGrand">0.00</span></div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Save &amp; Post Purchase Bill</button>
        </div>
    </div>
</form>
