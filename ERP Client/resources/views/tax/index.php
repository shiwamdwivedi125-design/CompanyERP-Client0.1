<div class="page-header">
    <div><h1 class="page-title">Tax &amp; GST Management</h1><p class="page-subtitle">Configurable tax slabs, CGST/SGST/IGST rules, and real-time tax liability summary.</p></div>
    <form method="get" action="/tax" class="page-actions">
        <input type="date" name="from" class="form-control" style="width:auto;" value="<?= e($from) ?>">
        <input type="date" name="to" class="form-control" style="width:auto;" value="<?= e($to) ?>">
        <button class="btn btn-dark btn-sm">Apply</button>
    </form>
</div>

<div class="grid-3 mb-3">
    <div class="kpi-card"><div class="kpi-label">Output Tax Collected (Sales)</div><div class="kpi-value"><?= money($summary['output']['total'] ?? 0) ?></div><div class="kpi-meta">CGST: <?= money($summary['output']['cgst'] ?? 0) ?> &bull; SGST: <?= money($summary['output']['sgst'] ?? 0) ?> &bull; IGST: <?= money($summary['output']['igst'] ?? 0) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Input Tax Credit (Purchases)</div><div class="kpi-value text-success"><?= money($summary['input']['total'] ?? 0) ?></div><div class="kpi-meta">CGST: <?= money($summary['input']['cgst'] ?? 0) ?> &bull; SGST: <?= money($summary['input']['sgst'] ?? 0) ?> &bull; IGST: <?= money($summary['input']['igst'] ?? 0) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Net Tax Payable</div><div class="kpi-value text-danger"><?= money($summary['net_payable']) ?></div><div class="kpi-meta">Output Tax &minus; Input Tax Credit</div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Configured Tax Rates</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Code</th><th>Name</th><th class="num">Total %</th><th class="num">CGST</th><th class="num">SGST</th><th class="num">IGST</th></tr></thead>
                <tbody>
                <?php foreach ($rates as $tr): ?>
                    <tr>
                        <td class="mono fw-600"><?= e($tr['code']) ?></td>
                        <td><?= e($tr['name']) ?></td>
                        <td class="num fw-600"><?= number_format((float) $tr['rate'], 2) ?>%</td>
                        <td class="num"><?= number_format((float) $tr['cgst_rate'], 2) ?>%</td>
                        <td class="num"><?= number_format((float) $tr['sgst_rate'], 2) ?>%</td>
                        <td class="num"><?= number_format((float) $tr['igst_rate'], 2) ?>%</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (can('tax.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Add Configurable Tax Rate</h2></div>
        <div class="card-body">
            <form method="post" action="/tax/rates">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Tax Category</label><select name="tax_category_id" class="form-control"><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Tax Code *</label><input type="text" name="code" class="form-control mono" required placeholder="GST3"></div>
                    <div class="form-group"><label>Display Name *</label><input type="text" name="name" class="form-control" required placeholder="GST 3% (Precious Metals)"></div>
                    <div class="form-group"><label>Total Rate % *</label><input type="number" step="0.01" min="0" max="100" name="rate" class="form-control" required></div>
                    <div class="form-group"><label>CGST % (Auto half if blank)</label><input type="number" step="0.01" name="cgst_rate" class="form-control"></div>
                    <div class="form-group"><label>SGST % (Auto half if blank)</label><input type="number" step="0.01" name="sgst_rate" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-primary">Save Tax Rule</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Tax Transaction Ledger</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Source</th><th>Direction</th><th class="num">Taxable</th><th class="num">CGST</th><th class="num">SGST</th><th class="num">IGST</th><th class="num">Total Tax</th></tr></thead>
            <tbody>
            <?php if (empty($summary['records'])): ?><tr><td colspan="8" class="empty-state">No tax transactions in selected range.</td></tr>
            <?php else: foreach ($summary['records'] as $tr): ?>
                <tr>
                    <td><?= fmt_date($tr['tax_date']) ?></td>
                    <td><?= ucfirst((string) $tr['source_type']) ?> #<?= (int) $tr['source_id'] ?></td>
                    <td><span class="badge <?= $tr['direction'] === 'output' ? 'badge-primary' : 'badge-success' ?>"><?= strtoupper((string) $tr['direction']) ?></span></td>
                    <td class="num"><?= money($tr['taxable_amount']) ?></td>
                    <td class="num"><?= money($tr['cgst_amount']) ?></td>
                    <td class="num"><?= money($tr['sgst_amount']) ?></td>
                    <td class="num"><?= money($tr['igst_amount']) ?></td>
                    <td class="num fw-600"><?= money($tr['total_tax']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
