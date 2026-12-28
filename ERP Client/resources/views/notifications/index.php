<div class="page-header">
    <div><h1 class="page-title">Notifications &amp; Payment Reminders</h1><p class="page-subtitle">Role-targeted financial alerts and automated due-date reminder history.</p></div>
    <div class="page-actions">
        <form method="post" action="/notifications/read" style="margin:0;"><?= csrf_field() ?><button class="btn btn-outline btn-sm">Mark All Read</button></form>
        <?php if (can('reminders.manage')): ?>
            <form method="post" action="/notifications/reminders/run" style="margin:0;"><?= csrf_field() ?><button class="btn btn-primary btn-sm">Run Reminder Scheduler Now</button></form>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Internal Notifications</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Title</th><th>Message</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php if (empty($items)): ?><tr><td colspan="4" class="empty-state">No notifications yet.</td></tr>
                <?php else: foreach ($items as $n): ?>
                    <tr style="<?= (int) $n['is_read'] === 0 ? 'background:#eff6ff;' : '' ?>">
                        <td class="fw-600"><?= e($n['title']) ?><div class="text-muted" style="font-size:11px;"><?= fmt_date($n['created_at']) ?></div></td>
                        <td><?= e($n['message']) ?></td>
                        <td><?= (int) $n['is_read'] === 0 ? '<span class="badge badge-primary">Unread</span>' : '<span class="badge badge-secondary">Read</span>' ?></td>
                        <td>
                            <div class="d-flex gap-2">
                                <?php if ($n['link_url']): ?><a href="<?= e($n['link_url']) ?>" class="btn btn-outline btn-sm">Open</a><?php endif; ?>
                                <?php if ((int) $n['is_read'] === 0): ?>
                                    <form method="post" action="/notifications/read" style="margin:0;"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="btn btn-outline btn-sm">Read</button></form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Automated Reminder History</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>Invoice</th><th>Customer</th><th>Type</th><th>Sent To</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($reminders)): ?><tr><td colspan="5" class="empty-state">No payment reminders dispatched yet.</td></tr>
                <?php else: foreach ($reminders as $rm): ?>
                    <tr>
                        <td><a href="/invoices/<?= (int) $rm['invoice_id'] ?>" class="mono fw-600"><?= e($rm['invoice_number']) ?></a></td>
                        <td><?= e($rm['customer_name']) ?></td>
                        <td><span class="badge badge-info"><?= e($rm['reminder_type']) ?></span></td>
                        <td><?= e($rm['sent_to']) ?></td>
                        <td><?= status_badge((string) $rm['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
