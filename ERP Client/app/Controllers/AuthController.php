<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLogger;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Support\Security;
use App\Support\Totp;

final class AuthController
{
    public function showLogin(Request $r): void
    {
        Response::view('auth/login', ['title' => 'Sign In'], 'auth');
    }

    public function login(Request $r): void
    {
        $email = strtolower($r->str('email'));
        $password = (string) $r->input('password', '');
        $rlKey = 'login_' . $r->ip() . '_' . $email;

        if (!Auth::checkRateLimit($rlKey, 6, 300)) {
            Response::redirect('/login', 'danger', 'Too many failed login attempts. Please wait 5 minutes before trying again.');
        }

        $user = Database::selectOne('SELECT * FROM users WHERE LOWER(email) = ?', [$email]);
        if (!$user || $user['status'] !== 'active' || !password_verify($password, (string) $user['password'])) {
            Auth::hitRateLimit($rlKey, 300);
            AuditLogger::log('auth.failed', 'users', $user ? (int) $user['id'] : null, "Failed login attempt for {$email}");
            Session::flash('_old', ['email' => $email]);
            Response::redirect('/login', 'danger', 'Invalid email address or password.');
        }

        Auth::clearRateLimit($rlKey);

        if ((int) ($user['two_factor_enabled'] ?? 0) === 1 && !empty($user['two_factor_secret'])) {
            Session::put('2fa_pending_user', (int) $user['id']);
            Response::redirect('/two-factor');
        }

        Auth::loginUser($user, $r->ip());
        Response::redirect(Auth::isCustomer() ? '/portal' : '/dashboard', 'success', 'Welcome back, ' . $user['name'] . '!');
    }

    public function showTwoFactor(Request $r): void
    {
        if (!Session::get('2fa_pending_user')) {
            Response::redirect('/login');
        }
        Response::view('auth/two_factor', ['title' => 'Two-Factor Verification'], 'auth');
    }

    public function verifyTwoFactor(Request $r): void
    {
        $uid = (int) Session::get('2fa_pending_user');
        if (!$uid) {
            Response::redirect('/login');
        }
        $user = Database::selectOne('SELECT * FROM users WHERE id = ? AND status = ?', [$uid, 'active']);
        $code = $r->str('code');
        if (!$user || !Totp::verify((string) $user['two_factor_secret'], $code)) {
            Response::redirect('/two-factor', 'danger', 'Invalid 6-digit authentication code.');
        }
        Session::forget('2fa_pending_user');
        Auth::loginUser($user, $r->ip());
        Response::redirect(Auth::isCustomer() ? '/portal' : '/dashboard', 'success', 'Two-factor verification succeeded.');
    }

    public function showRegister(Request $r): void
    {
        Response::view('auth/register', ['title' => 'Customer Registration'], 'auth');
    }

    public function register(Request $r): void
    {
        $errors = Validator::validate($r->all(), [
            'name'     => 'required|min:2|max:120',
            'email'    => 'required|email|max:180',
            'password' => 'required|min:8|max:100',
        ]);
        if ($errors) {
            Session::flash('_old', $r->all());
            Response::redirect('/register', 'danger', reset($errors));
        }
        if ($r->input('password') !== $r->input('password_confirmation')) {
            Response::redirect('/register', 'danger', 'Password confirmation does not match.');
        }
        $email = strtolower($r->str('email'));
        if (Database::scalar('SELECT id FROM users WHERE LOWER(email) = ?', [$email])) {
            Response::redirect('/register', 'danger', 'An account with this email already exists.');
        }

        $company = Database::selectOne('SELECT id FROM companies WHERE is_active = 1 ORDER BY id ASC');
        $companyId = (int) ($company['id'] ?? 1);
        $now = Database::now();

        $custId = Database::insert('customers', [
            'company_id'    => $companyId,
            'customer_code' => \App\Services\NumberingService::nextSimple($companyId, 'customers', 'customer_code', 'CUST'),
            'name'          => $r->str('name'),
            'company_name'  => $r->str('company_name'),
            'email'         => $email,
            'phone'         => $r->str('phone'),
            'status'        => 'active',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $uid = Database::insert('users', [
            'company_id'  => $companyId,
            'customer_id' => $custId,
            'name'        => $r->str('name'),
            'email'       => $email,
            'phone'       => $r->str('phone'),
            'password'    => password_hash((string) $r->input('password'), PASSWORD_BCRYPT),
            'status'      => 'active',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $roleId = (int) Database::scalar("SELECT id FROM roles WHERE slug = 'customer'");
        Database::insert('user_roles', ['user_id' => $uid, 'role_id' => $roleId, 'company_id' => $companyId]);

        $user = Database::selectOne('SELECT * FROM users WHERE id = ?', [$uid]);
        Auth::loginUser($user, $r->ip());
        Response::redirect('/portal', 'success', 'Account created! Welcome to the Customer Portal.');
    }

    public function showForgot(Request $r): void
    {
        Response::view('auth/forgot', ['title' => 'Forgot Password'], 'auth');
    }

    public function sendReset(Request $r): void
    {
        $email = strtolower($r->str('email'));
        $user = Database::selectOne('SELECT id, name, email FROM users WHERE LOWER(email) = ?', [$email]);
        if ($user) {
            $token = Security::randomToken(24);
            Database::execute('DELETE FROM password_reset_tokens WHERE LOWER(email) = ?', [$email]);
            Database::insert('password_reset_tokens', [
                'email'      => $email,
                'token'      => hash('sha256', $token),
                'created_at' => Database::now(),
            ]);
            $resetUrl = config('app.url') . '/reset-password?token=' . $token . '&email=' . urlencode($email);
            Mailer::send($email, 'Password Reset Request — LedgerCore ERP', "<p>Hello " . e($user['name']) . ",</p><p>Reset your password here: <a href='{$resetUrl}'>{$resetUrl}</a></p>");
        }
        Response::redirect('/forgot-password', 'success', 'If that email exists, a password reset link has been dispatched.');
    }

    public function showReset(Request $r): void
    {
        Response::view('auth/reset', [
            'title' => 'Reset Password',
            'token' => $r->str('token'),
            'email' => $r->str('email'),
        ], 'auth');
    }

    public function resetPassword(Request $r): void
    {
        $email = strtolower($r->str('email'));
        $token = $r->str('token');
        $password = (string) $r->input('password', '');
        if (strlen($password) < 8) {
            Response::redirect("/reset-password?token={$token}&email=" . urlencode($email), 'danger', 'Password must be at least 8 characters.');
        }
        $row = Database::selectOne('SELECT * FROM password_reset_tokens WHERE LOWER(email) = ?', [$email]);
        if (!$row || !hash_equals((string) $row['token'], hash('sha256', $token))) {
            Response::redirect('/forgot-password', 'danger', 'Invalid or expired reset token.');
        }
        Database::update('users', ['password' => password_hash($password, PASSWORD_BCRYPT), 'updated_at' => Database::now()], 'LOWER(email) = ?', [$email]);
        Database::execute('DELETE FROM password_reset_tokens WHERE LOWER(email) = ?', [$email]);
        Response::redirect('/login', 'success', 'Your password has been reset. Please sign in.');
    }

    public function logout(Request $r): void
    {
        Auth::logout();
        Response::redirect('/login', 'success', 'You have been signed out safely.');
    }

    public function profile(Request $r): void
    {
        $user = Auth::user();
        $secret = $user['two_factor_secret'] ?: Totp::generateSecret();
        $uri = Totp::otpAuthUri('LedgerCore ERP', (string) $user['email'], $secret);
        Response::view('auth/profile', [
            'title'      => 'Account & Security Profile',
            'user'       => $user,
            'roles'      => Auth::roleNames(),
            'newSecret'  => $secret,
            'otpAuthUri' => $uri,
        ], Auth::isCustomer() ? 'portal' : 'app');
    }

    public function updateProfile(Request $r): void
    {
        $user = Auth::user();
        $errors = Validator::validate($r->all(), ['name' => 'required|min:2|max:120']);
        if ($errors) {
            Response::redirect('/profile', 'danger', reset($errors));
        }
        Database::update('users', [
            'name'       => $r->str('name'),
            'phone'      => $r->str('phone'),
            'updated_at' => Database::now(),
        ], 'id = ?', [(int) $user['id']]);
        AuditLogger::log('profile.updated', 'users', (int) $user['id'], 'Updated profile details.');
        Response::redirect('/profile', 'success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $r): void
    {
        $user = Database::selectOne('SELECT * FROM users WHERE id = ?', [Auth::id()]);
        if (!password_verify((string) $r->input('current_password', ''), (string) $user['password'])) {
            Response::redirect('/profile', 'danger', 'Current password is incorrect.');
        }
        $new = (string) $r->input('new_password', '');
        if (strlen($new) < 8) {
            Response::redirect('/profile', 'danger', 'New password must be at least 8 characters.');
        }
        if ($new !== $r->input('confirm_password')) {
            Response::redirect('/profile', 'danger', 'Password confirmation does not match.');
        }
        Database::update('users', [
            'password'             => password_hash($new, PASSWORD_BCRYPT),
            'must_change_password' => 0,
            'updated_at'           => Database::now(),
        ], 'id = ?', [(int) $user['id']]);
        AuditLogger::log('profile.password_changed', 'users', (int) $user['id'], 'Password changed.');
        Response::redirect('/profile', 'success', 'Password changed successfully.');
    }

    public function toggleTwoFactor(Request $r): void
    {
        $user = Auth::user();
        $action = $r->str('action');
        if ($action === 'disable') {
            Database::update('users', ['two_factor_enabled' => 0, 'two_factor_secret' => null], 'id = ?', [(int) $user['id']]);
            Response::redirect('/profile', 'success', 'Two-factor authentication disabled.');
        }
        $secret = $r->str('secret');
        $code = $r->str('code');
        if (!Totp::verify($secret, $code)) {
            Response::redirect('/profile', 'danger', 'Invalid 6-digit TOTP code. Check your authenticator app time and try again.');
        }
        Database::update('users', ['two_factor_enabled' => 1, 'two_factor_secret' => $secret], 'id = ?', [(int) $user['id']]);
        AuditLogger::log('auth.2fa_enabled', 'users', (int) $user['id'], 'Enabled 2FA TOTP protection.');
        Response::redirect('/profile', 'success', 'Two-factor authentication is now enabled!');
    }
}
