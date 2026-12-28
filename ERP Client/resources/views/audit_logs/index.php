<div class="page-header">
    <div><h1 class="page-title">Immutable Security &amp; Financial Audit Logs</h1><p class="page-subtitle">Tracks logins, financial creations, approvals, reversals, IP addresses, and timestamps.</p></div>
</div>

<div class="card">
    <form method="get" action="/audit-logs" class="filter-bar">
        <input type="text" name="event" class="form-control" placeholder="Filter event (e.g. invoice, auth, journal)..." value="<?= e($event ?? '') ?>">
        <button type="submit" class="btn btn-dark btn-sm">Filter</button>
        <a href="/audit-logs" class="btn btn-outline btn-sm">Reset</a>
    </form>
    <div class="card-body p-0 table-responsive">
        <table class="erp-table">
            <thead><tr><th>Timestamp</th><th>Event</th><th>User</th><th>Description</th><th>Entity</th><th>IP Address</th></tr></thead>
            <tbody>
            <?php if (empty($paged['data'])): ?><tr><td colspan="6" class="empty-state">No audit logs recorded yet.</td></tr>
            <?php else: foreach ($paged['data'] as $log): ?>
                <tr>
                    <td class="mono" style="font-size:12px;"><?= e($log['created_at']) ?></td>
                    <td><span class="badge badge-primary mono"><?= e($log['event']) ?></span></td>
                    <td><?= e($log['user_name'] ?: 'System') ?><div class="text-muted" style="font-size:11px;"><?= e($log['user_email'] ?: '') ?></div></td>
                    <td><?= e($log['description']) ?></td>
                    <td class="mono" style="font-size:12px;"><?= e(($log['auditable_type'] ?? '') . ($log['auditable_id'] ? ' #' . $log['auditable_id'] : '')) ?></td>
                    <td class="mono" style="font-size:12px;"><?= e($log['ip_address'] ?: '—') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?= \App\Core\View::partial('pagination', ['paged' => $paged]) ?>
</div>
