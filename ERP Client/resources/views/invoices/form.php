<?php $isEdit = !empty($invoice); ?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $isEdit ? 'Edit Draft ' . e($invoice['invoice_number']) : 'Create New Invoice' ?></h1>
        <p class="page-subtitle">Backend enforces decimal-safe calculations and automatic GST (CGST+SGST / IGST) splits.</p>
    </div>
    <a href="/invoices" class="btn btn-outline">&larr; Back to Invoices</a>
</div>

<form method="post" action="<?= $isEdit ? '/invoices/' . (int) $invoice['id'] : '/invoices' ?>">
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-body">
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Customer *</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="">-- Select Customer --</option>
                        <?php $selCust = (int) ($invoice['customer_id'] ?? ($_GET['customer_id'] ?? 0)); ?>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $selCust === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> <?= $c['company_name'] ? '(' . e($c['company_name']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Invoice Date *</label><input type="date" name="invoice_date" class="form-control" value="<?= e($invoice['invoice_date'] ?? date('Y-m-d')) ?>" required></div>
                <div class="form-group"><label>Due Date *</label><input type="date" name="due_date" class="form-control" value="<?= e($invoice['due_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required></div>
                <div class="form-group"><label>Place of Supply</label><input type="text" name="place_of_supply" class="form-control" value="<?= e($invoice['place_of_supply'] ?? (current_company()['state'] ?? 'Maharashtra')) ?>"></div>
                <div class="form-group"><label>Header Discount</label><input type="number" step="0.01" min="0" name="discount_amount" id="docDiscountInput" class="form-control" value="<?= e($invoice['discount_amount'] ?? '0.00') ?>"></div>
                <div class="form-group" style="display:flex;align-items:center;padding-top:22px;">
                    <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="is_interstate" value="1" id="isInterstateCheck" <?= !empty($invoice['is_interstate']) ? 'checked' : '' ?>> Inter-state Supply (IGST)
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Invoice Line Items</h2>
            <button type="button" id="addLineRowBtn" class="btn btn-outline btn-sm">+ Add Line Item</button>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table" id="lineItemsTable">
                <thead><tr><th>Catalog</th><th>Description *</th><th>HSN/SAC</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>Tax</th><th class="num">Line Total</th><th></th></tr></thead>
                <tbody>
                <?php $rows = !empty($items) ? $items : [['product_id' => '', 'description' => '', 'hsn_sac_code' => '', 'quantity' => 1, 'unit_price' => '0.00', 'discount_amount' => '0.00', 'tax_rate_id' => '']]; ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <select name="item_product_id[]" class="form-control li-product" style="min-width:130px;">
                                <option value="">Custom</option>
                                <?php foreach ($products as $pr): ?>
                                    <option value="<?= (int) $pr['id'] ?>" <?= (int) $row['product_id'] === (int) $pr['id'] ? 'selected' : '' ?> data-name="<?= e($pr['name']) ?>" data-hsn="<?= e($pr['hsn_sac_code']) ?>" data-price="<?= e($pr['unit_price']) ?>" data-tax="<?= e($pr['tax_rate_id']) ?>"><?= e($pr['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="item_description[]" class="form-control li-desc" value="<?= e($row['description']) ?>" required placeholder="Product/Service description"></td>
                        <td><input type="text" name="item_hsn[]" class="form-control li-hsn mono" value="<?= e($row['hsn_sac_code'] ?? '') ?>" style="width:90px;"></td>
                        <td><input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control li-qty" value="<?= e($row['quantity']) ?>" style="width:80px;" required></td>
                        <td><input type="number" step="0.01" min="0" name="item_price[]" class="form-control li-price" value="<?= e($row['unit_price']) ?>" style="width:110px;" required></td>
                        <td><input type="number" step="0.01" min="0" name="item_discount[]" class="form-control li-disc" value="<?= e($row['discount_amount'] ?? '0.00') ?>" style="width:90px;"></td>
                        <td>
                            <select name="item_tax_rate_id[]" class="form-control li-tax" style="min-width:120px;">
                                <option value="" data-rate="0">0% Exempt</option>
                                <?php foreach ($taxRates as $tr): ?>
                                    <option value="<?= (int) $tr['id'] ?>" data-rate="<?= e($tr['rate']) ?>" <?= (int) $row['tax_rate_id'] === (int) $tr['id'] ? 'selected' : '' ?>><?= e($tr['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="num fw-600 li-total">0.00</td>
                        <td><button type="button" class="btn btn-outline btn-sm li-remove">&times;</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body">
            <div class="grid-2">
                <div>
                    <div class="form-group"><label>Customer Notes</label><textarea name="notes" class="form-control"><?= e($invoice['notes'] ?? 'Thank you for your business!') ?></textarea></div>
                    <div class="form-group"><label>Terms &amp; Conditions</label><textarea name="terms" class="form-control"><?= e($invoice['terms'] ?? 'Payment due within 30 days.') ?></textarea></div>
                </div>
                <div class="doc-totals">
                    <div class="doc-total-row"><span>Subtotal</span><strong id="prevSubtotal">0.00</strong></div>
                    <div class="doc-total-row"><span>Discount</span><strong id="prevDiscount">0.00</strong></div>
                    <div class="doc-total-row"><span>Taxable Amount</span><strong id="prevTaxable">0.00</strong></div>
                    <div class="doc-total-row"><span>CGST / SGST / IGST</span><span><span id="prevCgst">0.00</span> / <span id="prevSgst">0.00</span> / <span id="prevIgst">0.00</span></span></div>
                    <div class="doc-total-row grand"><span>Grand Total</span><span id="prevGrand">0.00</span></div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3 flex-wrap">
                <button type="submit" name="action" value="draft" class="btn btn-outline">Save as Draft</button>
                <?php if (can('invoices.post')): ?>
                    <button type="submit" name="action" value="post" class="btn btn-primary">Save &amp; Post to Ledger</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>
