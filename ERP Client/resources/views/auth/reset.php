<h2 style="margin:0 0 6px;font-size:20px;">Reset Password</h2>
<p class="text-muted" style="margin:0 0 18px;font-size:13px;">Choose a new strong password (minimum 8 characters).</p>
<form method="post" action="/reset-password">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" value="<?= e($email ?? '') ?>" required>
    </div>
    <div class="form-group">
        <label>New Password</label>
        <input type="password" name="password" class="form-control" required minlength="8">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">Reset Password</button>
</form>
