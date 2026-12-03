<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

class EventModel
{
    public static function list(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(e.event_name LIKE ? OR e.location LIKE ? OR e.description LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['status'])) {
            $where[] = 'e.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'e.end_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'e.start_date <= ?';
            $params[] = $filters['date_to'];
        }

        $sql = "SELECT e.*, u.name AS creator_name,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS registered_count,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id AND a.attendance_status = 'Present') AS present_count,
                    (SELECT COUNT(*) FROM certificates c WHERE c.event_id = e.id AND c.status = 'active') AS certificate_count
                FROM events e
                LEFT JOIN users u ON u.id = e.created_by
                WHERE " . implode(' AND ', $where) . '
                ORDER BY e.start_date DESC, e.id DESC';

        return Database::fetchAll($sql, $params);
    }

    public static function allForDropdown(): array
    {
        return Database::fetchAll('SELECT id, event_name, start_date, end_date, status FROM events ORDER BY start_date DESC, id DESC');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            "SELECT e.*, u.name AS creator_name,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS registered_count,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id AND a.attendance_status = 'Present') AS present_count,
                    (SELECT COUNT(*) FROM certificates c WHERE c.event_id = e.id AND c.status = 'active') AS certificate_count
             FROM events e
             LEFT JOIN users u ON u.id = e.created_by
             WHERE e.id = ? LIMIT 1",
            [$id]
        );
    }

    public static function create(array $data, int $userId): int
    {
        return Database::insert(
            'INSERT INTO events (event_name, start_date, end_date, description, location, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['event_name'],
                $data['start_date'],
                $data['end_date'],
                $data['description'] ?: null,
                $data['location'] ?: null,
                $data['status'],
                $userId,
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        Database::execute(
            'UPDATE events SET event_name = ?, start_date = ?, end_date = ?, description = ?, location = ?, status = ? WHERE id = ?',
            [
                $data['event_name'],
                $data['start_date'],
                $data['end_date'],
                $data['description'] ?: null,
                $data['location'] ?: null,
                $data['status'],
                $id,
            ]
        );
    }

    public static function hasCertificates(int $id): bool
    {
        $row = Database::fetch('SELECT id FROM certificates WHERE event_id = ? LIMIT 1', [$id]);
        return $row !== null;
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM events WHERE id = ?', [$id]);
    }
}
