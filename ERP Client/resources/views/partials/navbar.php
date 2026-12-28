<?php
$user = auth_user();
$co = current_company();
$unread = $user ? \App\Services\NotificationService::unreadCount(current_company_id(), (int) $user['id'], \App\Core\Auth::roles()) : 0;
$companies = has_role('super_admin') ? \App\Core\Database::select('SELECT id, name, code FROM companies WHERE is_active = 1 ORDER BY id ASC') : [];
$initials = strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 2));
?>
<header class="erp-topbar">
    <div class="topbar-left">
        <button type="button" id="mobileSidebarBtn" class="mobile-toggle" aria-label="Menu">&#9776;</button>
        <div class="global-search">
            <span class="search-icon">&#128269;</span>
            <input type="text" id="globalSearchInput" placeholder="Search invoices, customers, vendors, payments..." autocomplete="off">
            <div id="globalSearchResults" class="search-dropdown"></div>
        </div>
    </div>

    <div class="topbar-right">
        <?php if (count($companies) > 1): ?>
            <form method="post" action="/company/switch" style="margin:0;">
                <?= csrf_field() ?>
                <select name="company_id" class="form-control" style="padding:5px 10px;font-size:12.5px;font-weight:600;width:auto;" onchange="this.form.submit()">
                    <?php foreach ($companies as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === current_company_id() ? 'selected' : '' ?>>
                            <?= e($c['code']) ?> — <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php else: ?>
            <div class="company-chip"><?= e($co['name'] ?? 'Company') ?> (<?= e($co['currency_code'] ?? 'INR') ?>)</div>
        <?php endif; ?>

        <a href="/notifications" class="icon-btn" title="Notifications">
            &#128276;
            <?php if ($unread > 0): ?><span class="notif-dot"><?= (int) $unread ?></span><?php endif; ?>
        </a>

        <div class="user-menu">
            <button type="button" class="user-trigger" data-dropdown-toggle="userDropdown">
                <span class="user-avatar"><?= e($initials) ?></span>
                <span style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($user['name'] ?? 'User') ?></span>
                <span style="font-size:10px;color:#64748b;">&#9662;</span>
            </button>
            <div id="userDropdown" class="dropdown-menu">
                <div style="padding:8px 12px;border-bottom:1px solid #f1f5f9;">
                    <div style="font-weight:700;font-size:13px;"><?= e($user['name'] ?? '') ?></div>
                    <div style="font-size:11.5px;color:#64748b;"><?= e(implode(', ', \App\Core\Auth::roleNames())) ?></div>
                </div>
                <a href="/profile">User Profile &amp; 2FA</a>
                <?php if (can('settings.manage')): ?><a href="/settings">Company Settings</a><?php endif; ?>
                <form method="post" action="/logout" style="margin:0;">
                    <?= csrf_field() ?>
                    <button type="submit" style="color:#dc2626;font-weight:600;">Sign Out</button>
                </form>
            </div>
        </div>
    </div>
</header>
