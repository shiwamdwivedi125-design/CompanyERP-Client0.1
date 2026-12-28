<h2 style="margin:0 0 6px;font-size:20px;">Sign in to your account</h2>
<p class="text-muted" style="margin:0 0 18px;font-size:13px;">Enter your credentials to access LedgerCore ERP.</p>

<form method="post" action="/login">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" class="form-control" value="<?= e(old('email')) ?>" required autofocus placeholder="you@company.com">
    </div>
    <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" class="form-control" required placeholder="••••••••">
    </div>
    <div class="d-flex justify-between align-center mb-3" style="font-size:12.5px;">
        <a href="/forgot-password">Forgot password?</a>
        <a href="/register">Customer Registration</a>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">Sign In</button>
</form>

<?php if (config('app.demo_mode')): ?>
<div class="demo-creds">
    <strong>Local Demo Accounts</strong> (Password: <code>Password@123</code> — disable before production):<br>
    &bull; Super Admin: <code>admin@ledgercore.local</code><br>
    &bull; Business Admin: <code>badmin@ledgercore.local</code><br>
    &bull; Accountant: <code>accountant@ledgercore.local</code><br>
    &bull; Finance Staff: <code>finance@ledgercore.local</code><br>
    &bull; Sales Staff: <code>sales@ledgercore.local</code><br>
    &bull; Customer Portal: <code>customer@ledgercore.local</code>
</div>
<?php endif; ?>
