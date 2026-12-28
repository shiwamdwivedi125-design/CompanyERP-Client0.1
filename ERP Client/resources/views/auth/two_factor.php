<h2 style="margin:0 0 6px;font-size:20px;">Two-Factor Authentication</h2>
<p class="text-muted" style="margin:0 0 18px;font-size:13px;">Enter the 6-digit code from your authenticator app.</p>
<form method="post" action="/two-factor">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>6-Digit Verification Code</label>
        <input type="text" name="code" class="form-control mono" maxlength="6" pattern="\d{6}" required autofocus placeholder="000000" style="font-size:20px;letter-spacing:6px;text-align:center;">
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;padding:10px;">Verify &amp; Continue</button>
</form>
