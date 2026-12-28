<div class="page-header">
    <div><h1 class="page-title">Create Quotation</h1><p class="page-subtitle">All totals and GST splits are verified on the backend.</p></div>
    <a href="/quotations" class="btn btn-outline">&larr; Back</a>
</div>

<form method="post" action="/quotations">
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-body">
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Customer *</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?> <?= $c['company_name'] ? '(' . e($c['company_name']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Quotation Date *</label><input type="date" name="quotation_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="form-group"><label>Valid Until *</label><input type="date" name="valid_until" class="form-control" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required></div>
                <div class="form-group"><label>Place of Supply</label><input type="text" name="place_of_supply" class="form-control" value="<?= e(current_company()['state'] ?? 'Maharashtra') ?>"></div>
                <div class="form-group"><label>Header Discount</label><input type="number" step="0.01" min="0" name="discount_amount" id="docDiscountInput" class="form-control" value="0.00"></div>
                <div class="form-group" style="display:flex;align-items:center;padding-top:22px;">
                    <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="is_interstate" value="1" id="isInterstateCheck"> Inter-state Supply (IGST)
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quotation Line Items</h2>
            <button type="button" id="addLineRowBtn" class="btn btn-outline btn-sm">+ Add Line</button>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table" id="lineItemsTable">
                <thead><tr><th>Catalog</th><th>Description *</th><th>HSN/SAC</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>Tax Rate</th><th class="num">Line Total</th><th></th></tr></thead>
                <tbody>
                    <tr>
                        <td>
                            <select name="item_product_id[]" class="form-control li-product" style="min-width:130px;">
                                <option value="">Custom</option>
                                <?php foreach ($products as $pr): ?>
                                    <option value="<?= (int) $pr['id'] ?>" data-name="<?= e($pr['name']) ?>" data-hsn="<?= e($pr['hsn_sac_code']) ?>" data-price="<?= e($pr['unit_price']) ?>" data-tax="<?= e($pr['tax_rate_id']) ?>"><?= e($pr['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="item_description[]" class="form-control li-desc" required placeholder="Service or product"></td>
                        <td><input type="text" name="item_hsn[]" class="form-control li-hsn mono" style="width:90px;"></td>
                        <td><input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control li-qty" value="1" style="width:80px;" required></td>
                        <td><input type="number" step="0.01" min="0" name="item_price[]" class="form-control li-price" value="0.00" style="width:110px;" required></td>
                        <td><input type="number" step="0.01" min="0" name="item_discount[]" class="form-control li-disc" value="0.00" style="width:90px;"></td>
                        <td>
                            <select name="item_tax_rate_id[]" class="form-control li-tax" style="min-width:120px;">
                                <option value="" data-rate="0">0% Exempt</option>
                                <?php foreach ($taxRates as $tr): ?>
                                    <option value="<?= (int) $tr['id'] ?>" data-rate="<?= e($tr['rate']) ?>"><?= e($tr['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="num fw-600 li-total">0.00</td>
                        <td><button type="button" class="btn btn-outline btn-sm li-remove">&times;</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-body">
            <div class="grid-2">
                <div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div>
                    <div class="form-group"><label>Terms &amp; Conditions</label><textarea name="terms" class="form-control">Valid for 15 days from quotation date.</textarea></div>
                </div>
                <div class="doc-totals">
                    <div class="doc-total-row"><span>Subtotal</span><strong id="prevSubtotal">0.00</strong></div>
                    <div class="doc-total-row"><span>Discount</span><strong id="prevDiscount">0.00</strong></div>
                    <div class="doc-total-row"><span>Taxable Amount</span><strong id="prevTaxable">0.00</strong></div>
                    <div class="doc-total-row"><span>CGST / SGST / IGST</span><span><span id="prevCgst">0.00</span> / <span id="prevSgst">0.00</span> / <span id="prevIgst">0.00</span></span></div>
                    <div class="doc-total-row grand"><span>Estimated Total</span><span id="prevGrand">0.00</span></div>
                </div>
            </div>
            <div class="mt-3"><button type="submit" class="btn btn-primary">Save Quotation</button></div>
        </div>
    </div>
</form>
