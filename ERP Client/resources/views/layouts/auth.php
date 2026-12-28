<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign In') ?> — <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="/assets/css/erp.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:22px;">
        <div class="brand-mark">LC</div>
        <div>
            <div style="font-size:18px;font-weight:800;color:#0f172a;line-height:1.2"><?= e(config('app.name')) ?></div>
            <div style="font-size:11.5px;color:#64748b">Enterprise Accounting &amp; Financial Management</div>
        </div>
    </div>
    <?= \App\Core\View::partial('flash') ?>
    <?= $content ?>
</div>
<script src="/assets/js/erp.js"></script>
</body>
</html>
