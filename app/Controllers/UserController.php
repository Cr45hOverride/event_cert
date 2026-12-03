<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\UserModel;

class UserController
{
    public function index(): void
    {
        AuthMiddleware::requireSuperAdmin();
        $users = UserModel::all();
        View::render('users/index', [
            'pageTitle' => 'Users & Roles',
            'pageSubtitle' => 'Manage administrator accounts and module permissions',
            'activeNav' => 'users',
            'users' => $users,
            'availablePermissions' => UserModel::AVAILABLE_PERMISSIONS,
        ], 'layouts/admin');
    }

    public function form(?int $id = null): void
    {
        AuthMiddleware::requireSuperAdmin();
        $editUser = $id ? UserModel::findById($id) : null;
        if ($id && !$editUser) {
            Session::setFlash('error', 'User not found.');
            View::redirect('users/index.php');
        }

        View::render('users/form', [
            'pageTitle' => $editUser ? 'Edit User' : 'Create User',
            'activeNav' => 'users',
            'editUser' => $editUser,
            'availablePermissions' => UserModel::AVAILABLE_PERMISSIONS,
        ], 'layouts/admin');
    }

    public function save(?int $id = null): void
    {
        $admin = AuthMiddleware::requireSuperAdmin();
        Security::requireCsrf();

        $name = trim((string) ($_POST['name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'admin') === 'super_admin' ? 'super_admin' : 'admin';
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $permissions = is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : [];

        if ($name === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('error', 'Name, username, and a valid email are required.');
            View::redirect($id ? 'users/edit.php?id=' . $id : 'users/create.php');
        }
        if ($id === null && strlen($password) < 8) {
            Session::setFlash('error', 'Password must be at least 8 characters for new users.');
            View::redirect('users/create.php');
        }
        if (UserModel::usernameExists($username, $id)) {
            Session::setFlash('error', 'Username is already taken.');
            View::redirect($id ? 'users/edit.php?id=' . $id : 'users/create.php');
        }
        if (UserModel::emailExists($email, $id)) {
            Session::setFlash('error', 'Email address is already in use.');
            View::redirect($id ? 'users/edit.php?id=' . $id : 'users/create.php');
        }

        $data = [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'status' => $status,
            'permissions' => $permissions,
        ];

        if ($id === null) {
            $newId = UserModel::create($data);
            AuditLogModel::record((int) $admin['id'], 'CREATE', 'users', $newId, 'Created user: ' . $username);
            Session::setFlash('success', 'User created successfully.');
        } else {
            UserModel::update($id, $data);
            AuditLogModel::record((int) $admin['id'], 'UPDATE', 'users', $id, 'Updated user: ' . $username);
            Session::setFlash('success', 'User updated successfully.');
        }

        View::redirect('users/index.php');
    }

    public function delete(int $id): void
    {
        $admin = AuthMiddleware::requireSuperAdmin();
        Security::requireCsrf();

        if ($id === (int) $admin['id']) {
            Session::setFlash('error', 'You cannot delete your own account.');
            View::redirect('users/index.php');
        }

        $target = UserModel::findById($id);
        if ($target) {
            UserModel::delete($id);
            AuditLogModel::record((int) $admin['id'], 'DELETE', 'users', $id, 'Deleted user: ' . $target['username']);
            Session::setFlash('success', 'User deleted.');
        }
        View::redirect('users/index.php');
    }
}
