<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Session;
use App\Helpers\View;
use App\Models\UserModel;

class AuthMiddleware
{
    public static function check(): bool
    {
        Session::start();
        return !empty($_SESSION['user']['id']);
    }

    public static function currentUser(): ?array
    {
        Session::start();
        return $_SESSION['user'] ?? null;
    }

    public static function userId(): ?int
    {
        $user = self::currentUser();
        return $user ? (int) $user['id'] : null;
    }

    public static function isSuperAdmin(): bool
    {
        $user = self::currentUser();
        return $user !== null && ($user['role'] ?? '') === 'super_admin';
    }

    public static function hasPermission(string $permission): bool
    {
        $user = self::currentUser();
        if ($user === null) {
            return false;
        }
        if (($user['role'] ?? '') === 'super_admin') {
            return true;
        }
        $perms = $user['permissions'] ?? [];
        return in_array($permission, $perms, true);
    }

    public static function requireAuth(): array
    {
        if (!self::check()) {
            Session::setFlash('error', 'Please sign in to access the administration area.');
            View::redirect('login.php');
        }

        // Refresh user status from DB so deactivated users are immediately locked out
        $fresh = UserModel::findById((int) $_SESSION['user']['id']);
        if (!$fresh || $fresh['status'] !== 'active') {
            Session::destroy();
            Session::start();
            Session::setFlash('error', 'Your account is inactive or no longer exists.');
            View::redirect('login.php');
        }

        $perms = json_decode((string) ($fresh['permissions'] ?? '[]'), true);
        $_SESSION['user'] = [
            'id' => (int) $fresh['id'],
            'name' => $fresh['name'],
            'username' => $fresh['username'],
            'email' => $fresh['email'],
            'role' => $fresh['role'],
            'permissions' => is_array($perms) ? $perms : [],
        ];

        return $_SESSION['user'];
    }

    public static function requireSuperAdmin(): array
    {
        $user = self::requireAuth();
        if (($user['role'] ?? '') !== 'super_admin') {
            http_response_code(403);
            View::render('errors/403', ['pageTitle' => 'Access Denied'], 'layouts/admin');
            exit;
        }
        return $user;
    }

    public static function requirePermission(string $permission): array
    {
        $user = self::requireAuth();
        if (!self::hasPermission($permission)) {
            http_response_code(403);
            View::render('errors/403', ['pageTitle' => 'Access Denied'], 'layouts/admin');
            exit;
        }
        return $user;
    }
}
