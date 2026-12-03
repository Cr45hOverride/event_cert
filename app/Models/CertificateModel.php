<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;
use App\Helpers\Security;

class CertificateModel
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT c.*, p.full_name, p.ic_number, p.ic_number_normalized, p.email, p.phone,
                    e.event_name, e.start_date, e.end_date, e.location
             FROM certificates c
             JOIN participants p ON p.id = c.participant_id
             JOIN events e ON e.id = c.event_id
             WHERE c.id = ? LIMIT 1',
            [$id]
        );
    }

    public static function findByParticipantAndEvent(int $participantId, int $eventId): ?array
    {
        return Database::fetch(
            'SELECT * FROM certificates WHERE participant_id = ? AND event_id = ? LIMIT 1',
            [$participantId, $eventId]
        );
    }

    public static function list(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['event_id'])) {
            $where[] = 'c.event_id = ?';
            $params[] = (int) $filters['event_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(c.certificate_number LIKE ? OR p.full_name LIKE ? OR e.event_name LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        return Database::fetchAll(
            'SELECT c.*, p.full_name, p.ic_number_normalized, p.email, p.phone,
                    e.event_name, e.start_date, e.end_date, u.name AS generated_by_name
             FROM certificates c
             JOIN participants p ON p.id = c.participant_id
             JOIN events e ON e.id = c.event_id
             LEFT JOIN users u ON u.id = c.generated_by
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.generated_at DESC, c.id DESC',
            $params
        );
    }

    public static function nextCertificateNumber(string $prefix, string $year, int $pad = 6): string
    {
        $pattern = $prefix . '-' . $year . '-%';
        $row = Database::fetch(
            'SELECT certificate_number FROM certificates WHERE certificate_number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
            [$pattern]
        );

        $nextSeq = 1;
        if ($row && preg_match('/-(\d+)$/', $row['certificate_number'], $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        return sprintf('%s-%s-%0' . $pad . 'd', $prefix, $year, $nextSeq);
    }

    public static function createDownloadToken(int $certificateId, int $ttlHours = 168): string
    {
        $rawToken = Security::generateToken(32);
        $hash = Security::hashToken($rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + ($ttlHours * 3600));

        Database::insert(
            'INSERT INTO download_tokens (certificate_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$certificateId, $hash, $expiresAt]
        );

        return $rawToken;
    }

    public static function verifyDownloadToken(string $rawToken): ?array
    {
        $hash = Security::hashToken($rawToken);
        $row = Database::fetch(
            "SELECT dt.id AS token_id, dt.certificate_id, dt.expires_at,
                    c.status AS cert_status
             FROM download_tokens dt
             JOIN certificates c ON c.id = dt.certificate_id
             WHERE dt.token_hash = ? AND dt.expires_at > NOW() AND c.status = 'active'
             LIMIT 1",
            [$hash]
        );
        if (!$row) {
            return null;
        }

        Database::execute('UPDATE download_tokens SET used_at = NOW() WHERE id = ?', [(int) $row['token_id']]);
        return self::find((int) $row['certificate_id']);
    }
}
