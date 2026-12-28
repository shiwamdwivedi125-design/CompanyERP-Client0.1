<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

final class UserController
{
    public function index(Request $r): void
    {
        $co = current_company_id();
        $users = Database::select(
            "SELECT u.id, u.name, u.email, u.phone, u.status, u.last_login_at, u.last_login_ip,
                    GROUP_CONCAT(r.name, ', ') AS role_names
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.company_id = ?
             GROUP BY u.id ORDER BY u.id ASC",
            [$co]
        );
        $roles = Database::select('SELECT * FROM roles ORDER BY id ASC');
        $perms = Database::select('SELECT * FROM permissions ORDER BY module ASC, id ASC');
        $rolePermsRaw = Database::select('SELECT role_id, permission_id FROM role_permissions');
        $rolePerms = [];
        foreach ($rolePermsRaw as $rp) {
            $rolePerms[(int) $rp['role_id']][(int) $rp['permission_id']] = true;
        }
        Response::view('users/index', [
            'title'     => 'User Management & RBAC',
            'users'     => $users,
            'roles'     => $roles,
            'perms'     => $perms,
            'rolePerms' => $rolePerms,
        ]);
    }

    public function store(Request $r): void
    {
        $co = current_company_id();
        $errors = Validator::validate($r->all(), [
            'name'     => 'required|min:2|max:120',
            'email'    => 'required|email|max:180',
            'password' => 'required|min:8|max:100',
        ]);
        if ($errors) {
            Response::redirect('/users', 'danger', reset($errors));
        }
        $email = strtolower($r->str('email'));
        if (Database::scalar('SELECT id FROM users WHERE LOWER(email) = ?', [$email])) {
            Response::redirect('/users', 'danger', 'Email address is already registered.');
        }
        $uid = Database::insert('users', [
            'company_id' => $co,
            'name'       => $r->str('name'),
            'email'      => $email,
            'phone'      => $r->str('phone'),
            'password'   => password_hash((string) $r->input('password'), PASSWORD_BCRYPT),
            'status'     => 'active',
            'created_at' => Database::now(),
            'updated_at' => Database::now(),
        ]);
        $roleId = $r->int('role_id');
        if ($roleId > 0) {
            Database::insert('user_roles', ['user_id' => $uid, 'role_id' => $roleId, 'company_id' => $co]);
        }
        AuditLogger::log('user.created', 'users', $uid, "Created user {$email}");
        Response::redirect('/users', 'success', "User {$r->str('name')} created successfully.");
    }

    public function toggleStatus(Request $r): void
    {
        $co = current_company_id();
        $id = (int) $r->params['id'];
        if ($id === \App\Core\Auth::id()) {
            Response::redirect('/users', 'danger', 'You cannot deactivate your own account.');
        }
        $user = Database::selectOne('SELECT id, status, email FROM users WHERE id = ? AND company_id = ?', [$id, $co]);
        if (!$user) {
            Response::abort(404);
        }
        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        Database::update('users', ['status' => $newStatus, 'updated_at' => Database::now()], 'id = ?', [$id]);
        AuditLogger::log('user.status_changed', 'users', $id, "Set {$user['email']} to {$newStatus}");
        Response::redirect('/users', 'success', "User status updated to {$newStatus}.");
    }

    public function updateRolePermissions(Request $r): void
    {
        $roleId = $r->int('role_id');
        $permIds = array_map('intval', (array) $r->input('permission_ids', []));
        $role = Database::selectOne('SELECT * FROM roles WHERE id = ?', [$roleId]);
        if (!$role || $role['slug'] === 'super_admin') {
            Response::redirect('/users', 'warning', 'Super Admin always retains full system permissions.');
        }
        Database::transaction(static function () use ($roleId, $permIds, $role) {
            Database::execute('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);
            foreach ($permIds as $pid) {
                Database::insert('role_permissions', ['role_id' => $roleId, 'permission_id' => $pid]);
            }
            AuditLogger::log('rbac.updated', 'roles', $roleId, "Updated permissions for role {$role['name']}");
        });
        Response::redirect('/users', 'success', "Permissions updated for {$role['name']}.");
    }
}
