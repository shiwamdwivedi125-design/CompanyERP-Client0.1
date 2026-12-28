<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Customer Portal') ?> — <?= e(current_company()['name'] ?? config('app.name')) ?></title>
    <link rel="stylesheet" href="/assets/css/erp.css">
</head>
<body>
<header class="erp-topbar" style="padding:0 28px;">
    <div class="d-flex align-center gap-3">
        <div class="brand-mark">LC</div>
        <div>
            <strong style="font-size:15px;"><?= e(current_company()['name'] ?? 'LedgerCore ERP') ?></strong>
            <span class="badge badge-info" style="margin-left:8px;">Customer Portal</span>
        </div>
    </div>
    <div class="d-flex align-center gap-2">
        <a href="/portal" class="btn btn-outline btn-sm">My Account</a>
        <a href="/profile" class="btn btn-outline btn-sm">Security</a>
        <form method="post" action="/logout" style="margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-dark btn-sm">Logout</button>
        </form>
    </div>
</header>
<main class="erp-content" style="max-width:1200px;">
    <?= \App\Core\View::partial('flash') ?>
    <?= $content ?>
</main>
<script src="/assets/js/erp.js"></script>
</body>
</html>
