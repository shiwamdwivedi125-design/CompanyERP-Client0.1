<?php
$coId = current_company_id();
$u = auth_user();
$unread = $u ? \App\Services\NotificationService::unreadCount($coId, (int) $u['id'], \App\Core\Auth::roles()) : 0;
$navItems = [
    ['Overview', [
        ['/dashboard', '&#9635;', 'Dashboard', 'dashboard.view', null],
    ]],
    ['Parties & Sales', [
        ['/customers', '&#128101;', 'Customers', 'customers.view', null],
        ['/vendors', '&#127970;', 'Vendors', 'vendors.view', null],
        ['/sales', '&#128188;', 'Sales & Catalog', 'sales.view', null],
        ['/quotations', '&#128196;', 'Quotations', 'quotations.view', null],
        ['/invoices', '&#129534;', 'Invoices', 'invoices.view', null],
    ]],
    ['Cash & Operations', [
        ['/payments', '&#128179;', 'Payments', 'payments.view', null],
        ['/incomes', '&#128200;', 'Income', 'income.view', null],
        ['/expenses', '&#128184;', 'Expenses', 'expenses.view', null],
        ['/purchases', '&#128722;', 'Purchases', 'purchases.view', null],
        ['/bank-accounts', '&#127974;', 'Bank Accounts', 'banking.view', null],
        ['/transactions', '&#8644;', 'Transactions', 'banking.view', null],
    ]],
    ['Accounting & Tax', [
        ['/accounting', '&#128218;', 'Accounting / Ledger', 'accounting.view', null],
        ['/chart-of-accounts', '&#128451;', 'Chart of Accounts', 'accounting.view', null],
        ['/tax', '&#9878;', 'Tax Management', 'tax.view', null],
        ['/reports', '&#128202;', 'Financial Reports', 'reports.view', null],
    ]],
    ['System & Governance', [
        ['/notifications', '&#128276;', 'Notifications', 'notifications.view', $unread > 0 ? $unread : null],
        ['/users', '&#128100;', 'User Management', 'users.manage', null],
        ['/audit-logs', '&#128737;', 'Audit Logs', 'audit.view', null],
        ['/settings', '&#9881;', 'Settings', 'settings.manage', null],
    ]],
];
?>
<aside id="erpSidebar" class="erp-sidebar">
    <div class="sidebar-brand">
        <div class="brand-mark">LC</div>
        <div>
            <span class="brand-name">LedgerCore ERP</span>
            <span class="brand-sub"><?= e(current_company()['code'] ?? 'ACCOUNTING') ?> &bull; <?= strtoupper(\App\Core\Database::driver()) ?></span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($navItems as [$section, $links]): ?>
            <?php
            $visible = array_filter($links, static fn ($l) => can($l[3]));
            if (empty($visible)) continue;
            ?>
            <div class="nav-section"><?= e($section) ?></div>
            <?php foreach ($visible as [$href, $icon, $label, $perm, $badge]): ?>
                <a class="nav-link <?= active_nav($href) ?>" href="<?= e($href) ?>">
                    <span class="nav-icon"><?= $icon ?></span>
                    <span><?= e($label) ?></span>
                    <?php if ($badge): ?><span class="nav-badge"><?= (int) $badge ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        Double-Entry &bull; Multi-Company<br>
        PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> &bull; Oracle-Ready
    </div>
</aside>
