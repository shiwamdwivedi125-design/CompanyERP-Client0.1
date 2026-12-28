<div class="page-header">
    <div><h1 class="page-title">User Management &amp; RBAC</h1><p class="page-subtitle">Manage staff accounts, statuses, and configurable role permissions enforced on backend routes.</p></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">System Users</h2></div>
        <div class="card-body p-0 table-responsive">
            <table class="erp-table">
                <thead><tr><th>User</th><th>Role(s)</th><th>Last Login</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><div class="fw-600"><?= e($u['name']) ?></div><div class="text-muted" style="font-size:12px;"><?= e($u['email']) ?></div></td>
                        <td><span class="badge badge-primary"><?= e($u['role_names'] ?: 'User') ?></span></td>
                        <td style="font-size:12px;"><?= $u['last_login_at'] ? e($u['last_login_at']) : 'Never' ?></td>
                        <td><?= status_badge((string) $u['status']) ?></td>
                        <td>
                            <?php if ((int) $u['id'] !== \App\Core\Auth::id()): ?>
                                <form method="post" action="/users/<?= (int) $u['id'] ?>/toggle" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-outline btn-sm"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php else: ?><span class="text-muted" style="font-size:12px;">Current</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Create New Staff User</h2></div>
        <div class="card-body">
            <form method="post" action="/users">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Full Name *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control"></div>
                    <div class="form-group"><label>Role *</label><select name="role_id" class="form-control" required><?php foreach ($roles as $rl): ?><option value="<?= (int) $rl['id'] ?>"><?= e($rl['name']) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label>Initial Password (min 8 chars) *</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <button type="submit" class="btn btn-primary">Create User</button>
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Configurable Role Permissions</h2></div>
    <div class="card-body">
        <div class="grid-3">
        <?php foreach ($roles as $rl): ?>
            <div style="border:1px solid var(--border);border-radius:10px;padding:14px;">
                <h3 style="margin:0 0 6px;font-size:15px;"><?= e($rl['name']) ?></h3>
                <p class="text-muted" style="font-size:12px;margin:0 0 10px;"><?= e($rl['description']) ?></p>
                <?php if ($rl['slug'] === 'super_admin'): ?>
                    <span class="badge badge-dark">Full System Access (Immutable)</span>
                <?php else: ?>
                    <form method="post" action="/users/roles/permissions">
                        <?= csrf_field() ?>
                        <input type="hidden" name="role_id" value="<?= (int) $rl['id'] ?>">
                        <div style="max-height:220px;overflow-y:auto;border:1px solid #f1f5f9;padding:8px;border-radius:6px;margin-bottom:10px;">
                            <?php foreach ($perms as $pm): ?>
                                <label style="display:flex;gap:6px;align-items:center;font-size:12px;margin-bottom:4px;cursor:pointer;">
                                    <input type="checkbox" name="permission_ids[]" value="<?= (int) $pm['id'] ?>" <?= !empty($rolePerms[(int) $rl['id']][(int) $pm['id']]) ? 'checked' : '' ?>>
                                    <span><?= e($pm['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">Update Role Permissions</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
</div>
