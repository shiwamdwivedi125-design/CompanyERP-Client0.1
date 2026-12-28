<div class="page-header">
    <div><h1 class="page-title">Company &amp; ERP Settings</h1><p class="page-subtitle">Configure company identity, currency, GST, numbering, reminders, SMTP &amp; payment gateway.</p></div>
</div>

<div class="grid-2 mb-3">
    <div class="alert alert-info mb-0"><span><strong>Active Database Driver:</strong> <code class="mono"><?= strtoupper(e($dbDriver)) ?></code> (Oracle Primary Schema ready in <code>database/oracle/</code>)</span></div>
    <div class="alert <?= $gateway['configured'] ? 'alert-success' : 'alert-warning' ?> mb-0"><span><strong>Gateway:</strong> <?= e($gateway['message']) ?></span></div>
</div>

<div class="card"><div class="card-body">
    <form method="post" action="/settings" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <h3 style="margin-top:0;">Company Profile &amp; Tax Registration</h3>
        <div class="form-grid-3">
            <div class="form-group"><label>Company Name *</label><input type="text" name="name" class="form-control" value="<?= e($company['name']) ?>" required></div>
            <div class="form-group"><label>Legal Name</label><input type="text" name="legal_name" class="form-control" value="<?= e($company['legal_name'] ?? '') ?>"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= e($company['email'] ?? '') ?>"></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($company['phone'] ?? '') ?>"></div>
            <div class="form-group"><label>GSTIN</label><input type="text" name="gstin" class="form-control mono" value="<?= e($company['gstin'] ?? '') ?>"></div>
            <div class="form-group"><label>PAN Number</label><input type="text" name="pan_number" class="form-control mono" value="<?= e($company['pan_number'] ?? '') ?>"></div>
            <div class="form-group"><label>Address</label><input type="text" name="address_line1" class="form-control" value="<?= e($company['address_line1'] ?? '') ?>"></div>
            <div class="form-group"><label>City</label><input type="text" name="city" class="form-control" value="<?= e($company['city'] ?? '') ?>"></div>
            <div class="form-group"><label>State</label><input type="text" name="state" class="form-control" value="<?= e($company['state'] ?? '') ?>"></div>
            <div class="form-group"><label>Currency Code</label><input type="text" name="currency_code" class="form-control mono" value="<?= e($company['currency_code'] ?? 'INR') ?>"></div>
            <div class="form-group"><label>Currency Symbol</label><input type="text" name="currency_symbol" class="form-control" value="<?= e($company['currency_symbol'] ?? '₹') ?>"></div>
            <div class="form-group"><label>Financial Year Start Month (1-12)</label><input type="number" min="1" max="12" name="fiscal_year_start" class="form-control" value="<?= (int) ($company['fiscal_year_start'] ?? 4) ?>"></div>
            <div class="form-group"><label>Timezone</label><input type="text" name="timezone" class="form-control" value="<?= e($company['timezone'] ?? 'Asia/Kolkata') ?>"></div>
            <div class="form-group"><label>Company Logo (PNG/JPG)</label><input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp"></div>
        </div>

        <hr style="border:0;border-top:1px solid var(--border);margin:18px 0;">
        <h3>Numbering, GST &amp; Reminder Automation</h3>
        <div class="form-grid-3">
            <div class="form-group"><label>Invoice Prefix</label><input type="text" name="invoice_prefix" class="form-control mono" value="<?= e($settings['invoice_prefix'] ?? 'INV') ?>"></div>
            <div class="form-group"><label>Quotation Prefix</label><input type="text" name="quotation_prefix" class="form-control mono" value="<?= e($settings['quotation_prefix'] ?? 'QTN') ?>"></div>
            <div class="form-group"><label>Payment Prefix</label><input type="text" name="payment_prefix" class="form-control mono" value="<?= e($settings['payment_prefix'] ?? 'PAY') ?>"></div>
            <div class="form-group"><label>India GST Mode</label><select name="gst_enabled" class="form-control"><option value="1" <?= ($settings['gst_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled (CGST/SGST/IGST)</option><option value="0" <?= ($settings['gst_enabled'] ?? '') === '0' ? 'selected' : '' ?>>Disabled</option></select></div>
            <div class="form-group"><label>Automated Reminders</label><select name="reminder_enabled" class="form-control"><option value="1" <?= ($settings['reminder_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Enabled</option><option value="0" <?= ($settings['reminder_enabled'] ?? '') === '0' ? 'selected' : '' ?>>Disabled</option></select></div>
            <div class="form-group"><label>Reminder Intervals (Days)</label><input type="text" name="reminder_days" class="form-control mono" value="<?= e($settings['reminder_days'] ?? '7,3,0') ?>"></div>
        </div>
        <div class="form-group"><label>Default Invoice Terms</label><textarea name="default_terms" class="form-control"><?= e($settings['default_terms'] ?? '') ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div></div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Registered Companies (Multi-Company Isolation)</h2></div>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Company Name</th><th>City</th><th>Currency</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($companies as $c): ?>
                <tr>
                    <td class="mono fw-600"><?= e($c['code']) ?></td>
                    <td class="fw-600"><?= e($c['name']) ?></td>
                    <td><?= e($c['city'] ?: '—') ?></td>
                    <td><?= e($c['currency_code']) ?></td>
                    <td><?= status_badge((int) $c['is_active'] === 1 ? 'active' : 'inactive') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
