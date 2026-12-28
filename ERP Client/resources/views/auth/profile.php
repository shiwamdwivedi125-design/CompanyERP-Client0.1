<div class="page-header">
    <div>
        <h1 class="page-title">User Profile &amp; Security</h1>
        <p class="page-subtitle">Manage your account details, password, and optional TOTP two-factor authentication.</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Profile Information</h2></div>
        <div class="card-body">
            <form method="post" action="/profile">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Assigned Role(s)</label>
                    <div><?php foreach ($roles as $rn): ?><span class="badge badge-primary" style="margin-right:4px;"><?= e($rn) ?></span><?php endforeach; ?></div>
                </div>
                <button type="submit" class="btn btn-primary">Save Profile</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Change Password</h2></div>
        <div class="card-body">
            <form method="post" action="/profile/password">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password (min 8 chars) *</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" required>
                </div>
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-dark">Update Password</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Two-Factor Authentication (TOTP)</h2>
        <?= status_badge(((int) $user['two_factor_enabled'] === 1) ? 'active' : 'inactive') ?>
    </div>
    <div class="card-body">
        <?php if ((int) $user['two_factor_enabled'] === 1): ?>
            <p class="text-success fw-600">Two-factor authentication is currently protecting your account.</p>
            <form method="post" action="/profile/two-factor" data-confirm="Disable 2FA protection on your account?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="disable">
                <button type="submit" class="btn btn-danger">Disable 2FA</button>
            </form>
        <?php else: ?>
            <p class="text-muted">Add an authenticator app (Google Authenticator / Authy / 1Password) using this secret key:</p>
            <div class="alert alert-info">
                <span>Secret Key: <strong class="mono"><?= e($newSecret) ?></strong></span>
            </div>
            <form method="post" action="/profile/two-factor" class="d-flex gap-2 align-center flex-wrap">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="enable">
                <input type="hidden" name="secret" value="<?= e($newSecret) ?>">
                <input type="text" name="code" class="form-control mono" style="max-width:200px;" placeholder="Enter 6-digit code" maxlength="6" required>
                <button type="submit" class="btn btn-success">Verify &amp; Enable 2FA</button>
            </form>
        <?php endif; ?>
    </div>
</div>
