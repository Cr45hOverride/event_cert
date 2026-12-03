<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;

class AttendanceModel
{
    public static function listByEvent(int $eventId): array
    {
        return Database::fetchAll(
            'SELECT a.*, p.full_name, p.ic_number_normalized, p.phone, p.email,
                    c.id AS certificate_id, c.certificate_number, c.status AS certificate_status
             FROM attendance a
             JOIN participants p ON p.id = a.participant_id
             LEFT JOIN certificates c ON c.event_id = a.event_id AND c.participant_id = a.participant_id
             WHERE a.event_id = ?
             ORDER BY p.full_name ASC',
            [$eventId]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM attendance WHERE id = ? LIMIT 1', [$id]);
    }

    public static function exists(int $eventId, int $participantId): bool
    {
        $row = Database::fetch(
            'SELECT id FROM attendance WHERE event_id = ? AND participant_id = ? LIMIT 1',
            [$eventId, $participantId]
        );
        return $row !== null;
    }

    public static function register(int $eventId, int $participantId, string $status = 'Absent'): int
    {
        $attDate = $status === 'Present' ? date('Y-m-d H:i:s') : null;
        return Database::insert(
            'INSERT INTO attendance (event_id, participant_id, attendance_status, attendance_date)
             VALUES (?, ?, ?, ?)',
            [$eventId, $participantId, $status, $attDate]
        );
    }

    public static function updateStatus(int $id, string $status): void
    {
        $attDate = $status === 'Present' ? date('Y-m-d H:i:s') : null;
        Database::execute(
            'UPDATE attendance SET attendance_status = ?, attendance_date = ? WHERE id = ?',
            [$status, $attDate, $id]
        );
    }

    public static function hasCertificate(int $attendanceId): bool
    {
        $att = self::find($attendanceId);
        if (!$att) {
            return false;
        }
        $cert = Database::fetch(
            'SELECT id FROM certificates WHERE event_id = ? AND participant_id = ? LIMIT 1',
            [(int) $att['event_id'], (int) $att['participant_id']]
        );
        return $cert !== null;
    }

    public static function remove(int $id): void
    {
        Database::execute('DELETE FROM attendance WHERE id = ?', [$id]);
    }
}
