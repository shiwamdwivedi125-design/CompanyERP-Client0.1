<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($quot['quotation_number']) ?> <?= status_badge((string) $quot['status']) ?></h1>
        <p class="page-subtitle">Customer: <a href="/customers/<?= (int) $quot['customer_id'] ?>"><?= e($quot['customer_name']) ?></a> &bull; Valid until <?= fmt_date($quot['valid_until']) ?></p>
    </div>
    <div class="page-actions">
        <a href="/quotations/<?= (int) $quot['id'] ?>/pdf" class="btn btn-outline">Download PDF</a>
        <button type="button" onclick="window.print()" class="btn btn-outline">Print</button>
        <?php if (can('quotations.manage') && $quot['status'] !== 'converted'): ?>
            <form method="post" action="/quotations/<?= (int) $quot['id'] ?>/email" style="margin:0;"><?= csrf_field() ?><button class="btn btn-outline">Email Customer</button></form>
            <?php if ($quot['status'] === 'draft' || $quot['status'] === 'sent'): ?>
                <form method="post" action="/quotations/<?= (int) $quot['id'] ?>/status" style="margin:0;"><?= csrf_field() ?><input type="hidden" name="status" value="accepted"><button class="btn btn-success">Accept</button></form>
                <form method="post" action="/quotations/<?= (int) $quot['id'] ?>/status" style="margin:0;"><?= csrf_field() ?><input type="hidden" name="status" value="rejected"><button class="btn btn-danger">Reject</button></form>
            <?php endif; ?>
            <?php if (in_array($quot['status'], ['accepted', 'sent', 'draft'], true)): ?>
                <form method="post" action="/quotations/<?= (int) $quot['id'] ?>/convert" data-confirm="Convert this quotation into a draft invoice?" style="margin:0;">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary">Convert to Invoice &rarr;</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($quot['converted_invoice_id'])): ?>
            <a href="/invoices/<?= (int) $quot['converted_invoice_id'] ?>" class="btn btn-primary">View Converted Invoice &rarr;</a>
        <?php endif; ?>
    </div>
</div>

<div class="doc-sheet">
    <div class="doc-header">
        <div>
            <h2 style="margin:0 0 4px;"><?= e(current_company()['name'] ?? '') ?></h2>
            <div class="text-muted"><?= e(current_company()['address_line1'] ?? '') ?>, <?= e(current_company()['city'] ?? '') ?></div>
            <div class="mono">GSTIN: <?= e(current_company()['gstin'] ?: 'N/A') ?></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:22px;font-weight:800;">QUOTATION</div>
            <div class="mono fw-600"><?= e($quot['quotation_number']) ?></div>
            <div>Date: <?= fmt_date($quot['quotation_date']) ?> &bull; Valid Until: <?= fmt_date($quot['valid_until']) ?></div>
        </div>
    </div>

    <div class="mb-3">
        <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;">Prepared For</div>
        <strong><?= e($quot['customer_name']) ?></strong><?= $quot['company_name'] ? ' — ' . e($quot['company_name']) : '' ?><br>
        <span class="text-muted"><?= e($quot['address_line1'] ?? '') ?> <?= e($quot['city'] ?? '') ?> <?= e($quot['state'] ?? '') ?></span>
    </div>

    <table class="erp-table">
        <thead><tr><th>#</th><th>Description</th><th>HSN/SAC</th><th class="num">Qty</th><th class="num">Unit Price</th><th class="num">Tax</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($it['description']) ?></td>
                <td class="mono"><?= e($it['hsn_sac_code'] ?: '—') ?></td>
                <td class="num"><?= number_format((float) $it['quantity'], 2) ?></td>
                <td class="num"><?= money($it['unit_price']) ?></td>
                <td class="num"><?= money($it['tax_amount']) ?> (<?= number_format((float) $it['tax_rate'], 1) ?>%)</td>
                <td class="num fw-600"><?= money($it['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="doc-totals">
        <div class="doc-total-row"><span>Subtotal</span><span><?= money($quot['subtotal']) ?></span></div>
        <div class="doc-total-row"><span>Discount</span><span>-<?= money($quot['discount_amount']) ?></span></div>
        <div class="doc-total-row"><span>Taxable Amount</span><span><?= money($quot['taxable_amount']) ?></span></div>
        <?php if ((float) $quot['cgst_amount'] > 0): ?><div class="doc-total-row"><span>CGST</span><span><?= money($quot['cgst_amount']) ?></span></div><?php endif; ?>
        <?php if ((float) $quot['sgst_amount'] > 0): ?><div class="doc-total-row"><span>SGST</span><span><?= money($quot['sgst_amount']) ?></span></div><?php endif; ?>
        <?php if ((float) $quot['igst_amount'] > 0): ?><div class="doc-total-row"><span>IGST</span><span><?= money($quot['igst_amount']) ?></span></div><?php endif; ?>
        <div class="doc-total-row grand"><span>Grand Total</span><span><?= money($quot['grand_total']) ?></span></div>
    </div>
</div>
