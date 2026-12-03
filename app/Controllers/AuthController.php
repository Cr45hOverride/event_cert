<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\UserModel;

class AuthController
{
    public function showLogin(): void
    {
        if (AuthMiddleware::check()) {
            View::redirect('dashboard.php');
        }
        View::render('auth/login', [
            'pageTitle' => 'Admin Sign In',
        ], 'layouts/auth');
    }

    public function login(): void
    {
        Security::requireCsrf();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Session::setFlash('error', 'Please enter both username and password.');
            View::redirect('login.php');
        }

        $user = UserModel::findByUsername($username);
        if (!$user || !password_verify($password, $user['password'])) {
            AuditLogModel::record(null, 'LOGIN_FAILED', 'auth', null, 'Failed login attempt for username: ' . $username);
            Session::setFlash('error', 'Invalid username or password.');
            View::redirect('login.php');
        }

        if ($user['status'] !== 'active') {
            AuditLogModel::record((int) $user['id'], 'LOGIN_BLOCKED', 'auth', (int) $user['id'], 'Inactive account login attempt');
            Session::setFlash('error', 'Your account has been deactivated. Contact a Super Administrator.');
            View::redirect('login.php');
        }

        Session::regenerate();
        $perms = json_decode((string) ($user['permissions'] ?? '[]'), true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
            'permissions' => is_array($perms) ? $perms : [],
        ];

        UserModel::updateLastLogin((int) $user['id']);
        AuditLogModel::record((int) $user['id'], 'LOGIN_SUCCESS', 'auth', (int) $user['id'], 'User logged in');

        Session::setFlash('success', 'Welcome back, ' . $user['name'] . '.');
        View::redirect('dashboard.php');
    }

    public function logout(): void
    {
        $userId = AuthMiddleware::userId();
        if ($userId !== null) {
            AuditLogModel::record($userId, 'LOGOUT', 'auth', $userId, 'User logged out');
        }
        Session::destroy();
        Session::start();
        Session::setFlash('success', 'You have been signed out safely.');
        View::redirect('login.php');
    }
}
