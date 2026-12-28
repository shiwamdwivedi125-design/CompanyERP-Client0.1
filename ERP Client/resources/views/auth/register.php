<h2 style="margin:0 0 6px;font-size:20px;">Customer Registration</h2>
<p class="text-muted" style="margin:0 0 18px;font-size:13px;">Create a Customer Portal account to view invoices and payments.</p>

<form method="post" action="/register">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="name" class="form-control" value="<?= e(old('name')) ?>" required>
    </div>
    <div class="form-group">
        <label>Company Name</label>
        <input type="text" name="company_name" class="form-control" value="<?= e(old('company_name')) ?>">
    </div>
    <div class="form-grid">
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" class="form-control" value="<?= e(old('email')) ?>" required>
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= e(old('phone')) ?>">
        </div>
    </div>
    <div class="form-grid">
        <div class="form-group">
            <label>Password (min 8) *</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Confirm Password *</label>
            <input type="password" name="password_confirmation" class="form-control" required>
        </div>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">Create Portal Account</button>
    <div style="text-align:center;margin-top:14px;font-size:13px;"><a href="/login">Back to Sign In</a></div>
</form>
