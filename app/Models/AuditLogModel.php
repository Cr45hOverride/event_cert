<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;
use App\Helpers\Security;

class AuditLogModel
{
    public static function record(
        ?int $userId,
        string $action,
        string $module,
        ?int $recordId = null,
        ?string $details = null
    ): void {
        try {
            Database::insert(
                'INSERT INTO audit_logs (user_id, action, module, record_id, details, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$userId, $action, $module, $recordId, $details, Security::clientIp()]
            );
        } catch (\Throwable $e) {
            error_log('AuditLog insert failed: ' . $e->getMessage());
        }
    }

    public static function list(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['module'])) {
            $where[] = 'a.module = ?';
            $params[] = $filters['module'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'a.action = ?';
            $params[] = $filters['action'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(a.details LIKE ? OR u.username LIKE ? OR a.ip_address LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql = 'SELECT a.*, u.name AS user_name, u.username
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return Database::fetchAll($sql, $params);
    }

    public static function count(array $filters = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['module'])) {
            $where[] = 'a.module = ?';
            $params[] = $filters['module'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'a.action = ?';
            $params[] = $filters['action'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(a.details LIKE ? OR u.username LIKE ? OR a.ip_address LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $row = Database::fetch(
            'SELECT COUNT(*) AS cnt FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE ' . implode(' AND ', $where),
            $params
        );
        return (int) ($row['cnt'] ?? 0);
    }
}
