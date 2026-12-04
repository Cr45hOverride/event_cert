<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Database;
use App\Helpers\Security;

class ParticipantModel
{
    public const EDUCATION_STATUSES = [
        'Masih Bersekolah',
        'Tamat Sekolah',
        'Masih belajar Tahap Sijil',
        'Lepasan Sijil',
        'Lepasan Diploma',
        'Lepasan Ijazah',
    ];

    public const FIELD_REQUIRED_STATUSES = [
        'Masih belajar Tahap Sijil',
        'Lepasan Sijil',
        'Lepasan Diploma',
        'Lepasan Ijazah',
    ];

    public const FIELDS_OF_STUDY = [
        'Engineering',
        'Bukan Engineering',
    ];

    /**
     * Validate and normalize education_status and conditional field_of_study.
     * Returns ['error' => ?string, 'education_status' => ?string, 'field_of_study' => ?string].
     */
    public static function validateEducation(?string $status, ?string $field, bool $required = true): array
    {
        $status = trim((string) $status);
        $field = trim((string) $field);

        if ($status === '') {
            if ($required) {
                return ['error' => 'Sila pilih status pendidikan peserta.', 'education_status' => null, 'field_of_study' => null];
            }
            return ['error' => null, 'education_status' => null, 'field_of_study' => null];
        }

        if (!in_array($status, self::EDUCATION_STATUSES, true)) {
            return ['error' => 'Pilihan status pendidikan tidak sah.', 'education_status' => null, 'field_of_study' => null];
        }

        if (in_array($status, self::FIELD_REQUIRED_STATUSES, true)) {
            if (!in_array($field, self::FIELDS_OF_STUDY, true)) {
                return ['error' => 'Sila pilih bidang pengajian (Engineering atau Bukan Engineering).', 'education_status' => null, 'field_of_study' => null];
            }
            return ['error' => null, 'education_status' => $status, 'field_of_study' => $field];
        }

        // Masih Bersekolah / Tamat Sekolah -> no extra field needed
        return ['error' => null, 'education_status' => $status, 'field_of_study' => null];
    }
    public static function list(string $search = ''): array
    {
        $where = '1=1';
        $params = [];

        if ($search !== '') {
            $norm = Security::normalizeIc($search);
            $where = '(p.full_name LIKE ? OR p.ic_number_normalized LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)';
            $term = '%' . $search . '%';
            $params = [$term, '%' . $norm . '%', $term, $term];
        }

        return Database::fetchAll(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM attendance a WHERE a.participant_id = p.id) AS events_count,
                    (SELECT COUNT(*) FROM certificates c WHERE c.participant_id = p.id AND c.status = 'active') AS certificates_count
             FROM participants p
             WHERE {$where}
             ORDER BY p.full_name ASC",
            $params
        );
    }

    public static function allForSelect(): array
    {
        return Database::fetchAll('SELECT id, full_name, ic_number_normalized, email FROM participants ORDER BY full_name ASC');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM participants WHERE id = ? LIMIT 1', [$id]);
    }

    public static function findByNormalizedIc(string $icNorm): ?array
    {
        return Database::fetch('SELECT * FROM participants WHERE ic_number_normalized = ? LIMIT 1', [$icNorm]);
    }

    public static function create(array $data): int
    {
        $icNorm = Security::normalizeIc($data['ic_number']);
        $icFormatted = Security::formatIc($icNorm);
        $phoneFormatted = Security::formatPhone($data['phone'] ?? '');
        return Database::insert(
            'INSERT INTO participants (full_name, ic_number, ic_number_normalized, phone, email, education_status, field_of_study)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['full_name'],
                $icFormatted,
                $icNorm,
                $phoneFormatted ?: null,
                $data['email'] ?: null,
                $data['education_status'] ?? null,
                $data['field_of_study'] ?? null,
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        $icNorm = Security::normalizeIc($data['ic_number']);
        $icFormatted = Security::formatIc($icNorm);
        $phoneFormatted = Security::formatPhone($data['phone'] ?? '');
        Database::execute(
            'UPDATE participants SET full_name = ?, ic_number = ?, ic_number_normalized = ?, phone = ?, email = ?, education_status = ?, field_of_study = ? WHERE id = ?',
            [
                $data['full_name'],
                $icFormatted,
                $icNorm,
                $phoneFormatted ?: null,
                $data['email'] ?: null,
                $data['education_status'] ?? null,
                $data['field_of_study'] ?? null,
                $id,
            ]
        );
    }

    public static function hasDependencies(int $id): bool
    {
        $cert = Database::fetch('SELECT id FROM certificates WHERE participant_id = ? LIMIT 1', [$id]);
        if ($cert !== null) {
            return true;
        }
        $att = Database::fetch('SELECT id FROM attendance WHERE participant_id = ? LIMIT 1', [$id]);
        return $att !== null;
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM participants WHERE id = ?', [$id]);
    }

    public static function getAttendedEvents(int $participantId): array
    {
        return Database::fetchAll(
            'SELECT a.*, e.event_name, e.start_date, e.end_date, e.location, e.status AS event_status
             FROM attendance a
             JOIN events e ON e.id = a.event_id
             WHERE a.participant_id = ?
             ORDER BY e.start_date DESC',
            [$participantId]
        );
    }

    public static function getCertificates(int $participantId): array
    {
        return Database::fetchAll(
            'SELECT c.*, e.event_name, e.start_date, e.end_date, e.location
             FROM certificates c
             JOIN events e ON e.id = c.event_id
             WHERE c.participant_id = ?
             ORDER BY e.start_date DESC, c.generated_at DESC',
            [$participantId]
        );
    }
}
