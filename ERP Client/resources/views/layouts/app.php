<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'ERP') ?> — <?= e(current_company()['name'] ?? config('app.name')) ?></title>
    <link rel="stylesheet" href="/assets/css/erp.css">
</head>
<body>
<div class="erp-shell">
    <?= \App\Core\View::partial('sidebar') ?>
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>
    <div class="erp-main">
        <?= \App\Core\View::partial('navbar') ?>
        <main class="erp-content">
            <?= \App\Core\View::partial('flash') ?>
            <?= $content ?>
        </main>
    </div>
</div>
<script src="/assets/js/charts.js"></script>
<script src="/assets/js/erp.js"></script>
</body>
</html>
