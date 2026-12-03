<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

class UserModel
{
    public const AVAILABLE_PERMISSIONS = [
        'events' => 'Manage Events',
        'participants' => 'Manage Participants',
        'attendance' => 'Manage Attendance',
        'certificates' => 'Generate & Manage Certificates',
        'notifications' => 'Send & Retry Notifications',
        'reports' => 'View & Export Reports',
    ];

    public static function findByUsername(string $username): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE username = ? LIMIT 1',
            [trim($username)]
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = ? LIMIT 1', [$id]);
    }

    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT id, name, username, email, role, permissions, status, last_login_at, created_at
             FROM users ORDER BY role ASC, name ASC'
        );
    }

    public static function create(array $data): int
    {
        $perms = json_encode(array_values($data['permissions'] ?? []));
        return Database::insert(
            'INSERT INTO users (name, username, email, password, role, permissions, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['username'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role'],
                $perms,
                $data['status'] ?? 'active',
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        $perms = json_encode(array_values($data['permissions'] ?? []));
        if (!empty($data['password'])) {
            Database::execute(
                'UPDATE users SET name = ?, username = ?, email = ?, password = ?, role = ?, permissions = ?, status = ? WHERE id = ?',
                [
                    $data['name'],
                    $data['username'],
                    $data['email'],
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $data['role'],
                    $perms,
                    $data['status'],
                    $id,
                ]
            );
        } else {
            Database::execute(
                'UPDATE users SET name = ?, username = ?, email = ?, role = ?, permissions = ?, status = ? WHERE id = ?',
                [
                    $data['name'],
                    $data['username'],
                    $data['email'],
                    $data['role'],
                    $perms,
                    $data['status'],
                    $id,
                ]
            );
        }
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM users WHERE id = ?', [$id]);
    }

    public static function updateLastLogin(int $id): void
    {
        Database::execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public static function usernameExists(string $username, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $row = Database::fetch('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1', [$username, $excludeId]);
        } else {
            $row = Database::fetch('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
        }
        return $row !== null;
    }

    public static function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $row = Database::fetch('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1', [$email, $excludeId]);
        } else {
            $row = Database::fetch('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
        }
        return $row !== null;
    }
}
