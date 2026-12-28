<h2 style="margin:0 0 6px;font-size:20px;">Forgot Password</h2>
<p class="text-muted" style="margin:0 0 18px;font-size:13px;">Enter your registered email to receive a password reset link.</p>
<form method="post" action="/forgot-password">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">Send Reset Link</button>
    <div style="text-align:center;margin-top:14px;font-size:13px;"><a href="/login">Back to Sign In</a></div>
</form>
