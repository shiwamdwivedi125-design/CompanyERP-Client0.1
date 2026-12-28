<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($inv['invoice_number']) ?> <?= status_badge((string) $inv['status']) ?></h1>
        <p class="page-subtitle">Customer: <a href="/customers/<?= (int) $inv['customer_id'] ?>"><?= e($inv['customer_name']) ?></a> &bull; Due: <?= fmt_date($inv['due_date']) ?></p>
    </div>
    <div class="page-actions">
        <a href="/invoices/<?= (int) $inv['id'] ?>/pdf" class="btn btn-outline">Download PDF</a>
        <button type="button" onclick="window.print()" class="btn btn-outline">Print</button>
        <form method="post" action="/invoices/<?= (int) $inv['id'] ?>/email" style="margin:0;"><?= csrf_field() ?><button class="btn btn-outline">Email PDF</button></form>
        <?php if (can('invoices.create')): ?>
            <form method="post" action="/invoices/<?= (int) $inv['id'] ?>/duplicate" style="margin:0;"><?= csrf_field() ?><button class="btn btn-outline">Duplicate</button></form>
        <?php endif; ?>
        <?php if ($inv['status'] === 'draft' && can('invoices.create')): ?>
            <a href="/invoices/<?= (int) $inv['id'] ?>/edit" class="btn btn-dark">Edit Draft</a>
        <?php endif; ?>
        <?php if ($inv['status'] === 'draft' && can('invoices.post')): ?>
            <form method="post" action="/invoices/<?= (int) $inv['id'] ?>/post" style="margin:0;"><?= csrf_field() ?><button class="btn btn-primary">Post Invoice</button></form>
        <?php endif; ?>
        <?php if (in_array($inv['status'], ['sent','partially_paid','overdue'], true) && can('reminders.manage')): ?>
            <form method="post" action="/invoices/<?= (int) $inv['id'] ?>/reminder" style="margin:0;"><?= csrf_field() ?><button class="btn btn-outline">Send Reminder</button></form>
        <?php endif; ?>
        <?php if (!in_array($inv['status'], ['draft','cancelled'], true) && (float) $inv['paid_amount'] == 0.0 && can('invoices.cancel')): ?>
            <form method="post" action="/invoices/<?= (int) $inv['id'] ?>/cancel" data-confirm="Cancel this invoice and post a reversing journal entry?" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="reason" value="Cancelled from invoice view">
                <button class="btn btn-danger">Cancel &amp; Reverse</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- PRINTABLE INVOICE SHEET -->
<div class="doc-sheet mb-3">
    <div class="doc-header">
        <div>
            <h2 style="margin:0 0 4px;"><?= e(current_company()['name'] ?? '') ?></h2>
            <div class="text-muted"><?= e(current_company()['address_line1'] ?? '') ?>, <?= e(current_company()['city'] ?? '') ?> <?= e(current_company()['state'] ?? '') ?></div>
            <div class="mono">GSTIN: <?= e(current_company()['gstin'] ?: 'N/A') ?></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:22px;font-weight:800;">TAX INVOICE</div>
            <div class="mono fw-600"><?= e($inv['invoice_number']) ?></div>
            <div>Date: <?= fmt_date($inv['invoice_date']) ?> &bull; Due: <?= fmt_date($inv['due_date']) ?></div>
            <?php if (!empty($inv['journal_entry_id'])): ?>
                <div class="no-print"><a href="/accounting/journals/<?= (int) $inv['journal_entry_id'] ?>" style="font-size:12px;">View Ledger Journal Entry &rarr;</a></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-2 mb-3">
        <div>
            <div class="text-muted" style="font-size:11px;font-weight:700;text-transform:uppercase;">Bill To</div>
            <strong><?= e($inv['customer_name']) ?></strong><?= $inv['company_name'] ? ' — ' . e($inv['company_name']) : '' ?><br>
            <span class="text-muted"><?= e(trim(($inv['address_line1'] ?? '') . ', ' . ($inv['city'] ?? '') . ', ' . ($inv['state'] ?? ''), ', ')) ?></span><br>
            <?php if (!empty($inv['gstin'])): ?><span class="mono">GSTIN: <?= e($inv['gstin']) ?></span><?php endif; ?>
        </div>
        <div style="text-align:right;">
            <div><strong>Place of Supply:</strong> <?= e($inv['place_of_supply'] ?: '—') ?> (<?= !empty($inv['is_interstate']) ? 'Inter-state IGST' : 'Intra-state CGST+SGST' ?>)</div>
            <div><strong>Currency:</strong> <?= e($inv['currency_code']) ?></div>
        </div>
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

    <div class="grid-2 mt-3">
        <div>
            <?php if ($inv['notes']): ?><div><strong>Notes:</strong><p class="text-muted"><?= e($inv['notes']) ?></p></div><?php endif; ?>
            <?php if ($inv['terms']): ?><div><strong>Terms:</strong><p class="text-muted"><?= e($inv['terms']) ?></p></div><?php endif; ?>
        </div>
        <div class="doc-totals" style="margin-top:0;">
            <div class="doc-total-row"><span>Subtotal</span><span><?= money($inv['subtotal']) ?></span></div>
            <div class="doc-total-row"><span>Discount</span><span>-<?= money($inv['discount_amount']) ?></span></div>
            <div class="doc-total-row"><span>Taxable Amount</span><span><?= money($inv['taxable_amount']) ?></span></div>
            <?php if ((float) $inv['cgst_amount'] > 0): ?><div class="doc-total-row"><span>CGST</span><span><?= money($inv['cgst_amount']) ?></span></div><?php endif; ?>
            <?php if ((float) $inv['sgst_amount'] > 0): ?><div class="doc-total-row"><span>SGST</span><span><?= money($inv['sgst_amount']) ?></span></div><?php endif; ?>
            <?php if ((float) $inv['igst_amount'] > 0): ?><div class="doc-total-row"><span>IGST</span><span><?= money($inv['igst_amount']) ?></span></div><?php endif; ?>
            <div class="doc-total-row grand"><span>Grand Total</span><span><?= money($inv['grand_total']) ?></span></div>
            <div class="doc-total-row text-success fw-600"><span>Paid Amount</span><span><?= money($inv['paid_amount']) ?></span></div>
            <?php if ((float) $inv['credit_amount'] > 0): ?><div class="doc-total-row text-info fw-600"><span>Credit Notes Applied</span><span><?= money($inv['credit_amount']) ?></span></div><?php endif; ?>
            <div class="doc-total-row text-danger fw-bold"><span>Outstanding Balance</span><span><?= money($inv['outstanding_amount']) ?></span></div>
        </div>
    </div>
</div>

<!-- RECORD PARTIAL / FULL PAYMENT & HISTORY -->
<div class="grid-2 no-print">
    <?php if (in_array($inv['status'], ['sent','partially_paid','overdue'], true) && (float) $inv['outstanding_amount'] > 0 && can('payments.manage')): ?>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Record Payment (Partial or Full)</h2></div>
        <div class="card-body">
            <form method="post" action="/invoices/<?= (int) $inv['id'] ?>/payment">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Amount *</label><input type="number" step="0.01" min="0.01" max="<?= e($inv['outstanding_amount']) ?>" name="amount" class="form-control" value="<?= e($inv['outstanding_amount']) ?>" required></div>
                    <div class="form-group"><label>Payment Date *</label><input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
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
                        <label>Deposit To Bank</label>
                        <select name="bank_account_id" class="form-control">
                            <?php foreach ($banks as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= e($b['account_name']) ?> (XXXX<?= e($b['account_last4']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Reference #</label><input type="text" name="reference_number" class="form-control" placeholder="UTR / Cheque #"></div>
                    <div class="form-group"><label>Transaction ID</label><input type="text" name="transaction_id" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-success">Record Payment &amp; Post to Ledger</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Payment History &amp; Supporting Documents</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?><tr><td colspan="5" class="empty-state">No payments recorded yet.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td><a href="/payments/<?= (int) $p['id'] ?>" class="mono fw-600"><?= e($p['payment_number']) ?></a></td>
                        <td><?= fmt_date($p['payment_date']) ?></td>
                        <td><?= e($p['payment_method']) ?></td>
                        <td class="num fw-600 text-success"><?= money($p['amount']) ?></td>
                        <td><?= status_badge((string) $p['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body" style="border-top:1px solid var(--border);">
            <strong style="font-size:13px;">Supporting Documents (<?= count($attachments) ?>)</strong>
            <?php if (!empty($attachments)): ?>
                <ul style="margin:8px 0;padding-left:18px;font-size:13px;">
                    <?php foreach ($attachments as $att): ?>
                        <li><a href="/attachments/<?= (int) $att['id'] ?>" target="_blank"><?= e($att['original_name']) ?></a> (<?= number_format($att['file_size'] / 1024, 1) ?> KB)</li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" action="/attachments" enctype="multipart/form-data" class="d-flex gap-2 align-center mt-2 flex-wrap">
                <?= csrf_field() ?>
                <input type="hidden" name="attachable_type" value="invoice">
                <input type="hidden" name="attachable_id" value="<?= (int) $inv['id'] ?>">
                <input type="file" name="document" class="form-control" style="max-width:260px;" required>
                <button type="submit" class="btn btn-outline btn-sm">Upload Document</button>
            </form>
        </div>
    </div>
</div>
