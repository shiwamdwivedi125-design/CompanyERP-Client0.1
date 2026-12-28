<div class="page-header">
    <div>
        <h1 class="page-title">Sales, Products &amp; Credit Notes</h1>
        <p class="page-subtitle">Manage your billable products/services catalog, HSN/SAC codes, and sales credit notes.</p>
    </div>
    <div class="page-actions">
        <a href="/quotations/create" class="btn btn-outline">+ New Quotation</a>
        <a href="/invoices/create" class="btn btn-primary">+ New Invoice</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label">Posted Sales</div><div class="kpi-value"><?= money($stats['total_sales']) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Collected</div><div class="kpi-value text-success"><?= money($stats['collected']) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Receivables</div><div class="kpi-value text-danger"><?= money($stats['outstanding']) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Credit Notes Issued</div><div class="kpi-value"><?= money($stats['credit_notes']) ?></div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Products &amp; Services Catalog</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>SKU / HSN</th><th>Name</th><th>Type</th><th class="num">Price</th><th>Tax</th></tr></thead>
                <tbody>
                <?php if (empty($products)): ?><tr><td colspan="5" class="empty-state">No catalog items yet.</td></tr>
                <?php else: foreach ($products as $pr): ?>
                    <tr>
                        <td class="mono"><?= e($pr['sku'] ?: '—') ?><div class="text-muted" style="font-size:11px;"><?= e($pr['hsn_sac_code'] ?: '') ?></div></td>
                        <td class="fw-600"><?= e($pr['name']) ?></td>
                        <td><?= e(ucfirst((string) $pr['item_type'])) ?></td>
                        <td class="num"><?= money($pr['unit_price']) ?></td>
                        <td><?= e($pr['tax_name'] ?: '0%') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (can('sales.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Add Product / Service</h2></div>
        <div class="card-body">
            <form method="post" action="/sales/products">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Item Name *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="form-group"><label>SKU</label><input type="text" name="sku" class="form-control mono"></div>
                    <div class="form-group"><label>Type</label><select name="item_type" class="form-control"><option value="service">Service</option><option value="product">Product</option></select></div>
                    <div class="form-group"><label>HSN / SAC Code</label><input type="text" name="hsn_sac_code" class="form-control mono" placeholder="998314"></div>
                    <div class="form-group"><label>Unit Price *</label><input type="number" step="0.01" name="unit_price" class="form-control" required value="0.00"></div>
                    <div class="form-group"><label>Default Tax Rate</label><select name="tax_rate_id" class="form-control"><option value="">None (0%)</option><?php foreach ($taxRates as $tr): ?><option value="<?= (int) $tr['id'] ?>"><?= e($tr['name']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Description</label><input type="text" name="description" class="form-control"></div>
                <button type="submit" class="btn btn-primary">Add to Catalog</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Credit Notes</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Note #</th><th>Date</th><th>Customer</th><th>Invoice</th><th class="num">Total</th></tr></thead>
                <tbody>
                <?php if (empty($creditNotes)): ?><tr><td colspan="5" class="empty-state">No credit notes issued.</td></tr>
                <?php else: foreach ($creditNotes as $cn): ?>
                    <tr><td class="mono fw-600"><?= e($cn['note_number']) ?></td><td><?= fmt_date($cn['note_date']) ?></td><td><?= e($cn['customer_name']) ?></td><td><?= e($cn['invoice_number'] ?: '—') ?></td><td class="num fw-600"><?= money($cn['total_amount']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (can('sales.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Issue Credit Note (Sales Return)</h2></div>
        <div class="card-body">
            <form method="post" action="/sales/credit-notes">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Select Open Invoice *</label>
                    <select name="invoice_id" class="form-control" required>
                        <option value="">-- Select Invoice --</option>
                        <?php foreach ($postedInvoices as $pi): ?>
                            <option value="<?= (int) $pi['id'] ?>"><?= e($pi['invoice_number']) ?> (Due: <?= money($pi['outstanding_amount']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid">
                    <div class="form-group"><label>Subtotal *</label><input type="number" step="0.01" name="subtotal" class="form-control" required></div>
                    <div class="form-group"><label>Tax %</label><input type="number" step="0.01" name="tax_rate" class="form-control" value="0"></div>
                </div>
                <div class="form-group"><label>Reason *</label><input type="text" name="reason" class="form-control" required placeholder="Discount / returned goods"></div>
                <button type="submit" class="btn btn-dark">Post Credit Note</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
