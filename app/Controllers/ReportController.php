<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\EventModel;

class ReportController
{
    public function index(): void
    {
        AuthMiddleware::requirePermission('reports');

        $type = (string) ($_GET['type'] ?? 'participation');
        if (!in_array($type, ['participation', 'attendance', 'certificates', 'email', 'whatsapp'], true)) {
            $type = 'participation';
        }

        $filters = [
            'event_id' => (int) ($_GET['event_id'] ?? 0),
            'event_date' => trim((string) ($_GET['event_date'] ?? '')),
            'participant_name' => trim((string) ($_GET['participant_name'] ?? '')),
            'attendance_status' => trim((string) ($_GET['attendance_status'] ?? '')),
            'certificate_status' => trim((string) ($_GET['certificate_status'] ?? '')),
        ];

        $rows = $this->queryReport($type, $filters);

        if (($_GET['export'] ?? '') === 'csv') {
            $this->exportCsv($type, $rows);
            return;
        }

        View::render('reports/index', [
            'pageTitle' => 'Reports & Exports',
            'pageSubtitle' => 'Filterable institutional reports with CSV export and print view',
            'activeNav' => 'reports',
            'type' => $type,
            'filters' => $filters,
            'events' => EventModel::allForDropdown(),
            'rows' => $rows,
        ], 'layouts/admin');
    }

    private function queryReport(string $type, array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if ($filters['event_id'] > 0) {
            $where[] = 'e.id = ?';
            $params[] = $filters['event_id'];
        }
        if ($filters['event_date'] !== '') {
            $where[] = '(e.start_date <= ? AND e.end_date >= ?)';
            $params[] = $filters['event_date'];
            $params[] = $filters['event_date'];
        }

        if ($type === 'participation') {
            $sql = "SELECT e.event_name, e.start_date, e.end_date, e.location, e.status AS event_status,
                           COUNT(a.id) AS total_registered,
                           SUM(CASE WHEN a.attendance_status = 'Present' THEN 1 ELSE 0 END) AS total_present,
                           SUM(CASE WHEN a.attendance_status = 'Absent' THEN 1 ELSE 0 END) AS total_absent,
                           COUNT(c.id) AS total_certificates
                    FROM events e
                    LEFT JOIN attendance a ON a.event_id = e.id
                    LEFT JOIN certificates c ON c.event_id = e.id AND c.participant_id = a.participant_id AND c.status = 'active'
                    WHERE " . implode(' AND ', $where) . '
                    GROUP BY e.id, e.event_name, e.start_date, e.end_date, e.location, e.status
                    ORDER BY e.start_date DESC';
            return Database::fetchAll($sql, $params);
        }

        if ($filters['participant_name'] !== '') {
            $where[] = 'p.full_name LIKE ?';
            $params[] = '%' . $filters['participant_name'] . '%';
        }
        if ($filters['attendance_status'] !== '') {
            $where[] = 'a.attendance_status = ?';
            $params[] = $filters['attendance_status'];
        }
        if ($filters['certificate_status'] === 'issued') {
            $where[] = 'c.id IS NOT NULL';
        } elseif ($filters['certificate_status'] === 'not_issued') {
            $where[] = 'c.id IS NULL';
        }

        if ($type === 'attendance') {
            $sql = 'SELECT e.event_name, e.start_date, e.end_date, p.full_name, p.ic_number_normalized,
                           p.education_status, p.field_of_study, p.email, p.phone,
                           a.attendance_status, a.attendance_date,
                           IFNULL(c.certificate_number, "Not Issued") AS certificate_number
                    FROM attendance a
                    JOIN events e ON e.id = a.event_id
                    JOIN participants p ON p.id = a.participant_id
                    LEFT JOIN certificates c ON c.event_id = a.event_id AND c.participant_id = a.participant_id
                    WHERE ' . implode(' AND ', $where) . '
                    ORDER BY e.start_date DESC, p.full_name ASC';
            return Database::fetchAll($sql, $params);
        }

        if ($type === 'certificates') {
            $sql = 'SELECT c.certificate_number, c.generated_at, c.template_version, c.status,
                           p.full_name, p.ic_number_normalized, p.email,
                           e.event_name, e.start_date, e.end_date
                    FROM certificates c
                    JOIN participants p ON p.id = c.participant_id
                    JOIN events e ON e.id = c.event_id
                    LEFT JOIN attendance a ON a.event_id = c.event_id AND a.participant_id = c.participant_id
                    WHERE ' . implode(' AND ', $where) . '
                    ORDER BY c.generated_at DESC';
            return Database::fetchAll($sql, $params);
        }

        $channel = $type === 'whatsapp' ? 'whatsapp' : 'email';
        $where[] = 'nl.notification_type = ?';
        $params[] = $channel;

        $sql = 'SELECT nl.notification_type, nl.recipient, nl.status, nl.provider_response, nl.sent_at, nl.created_at,
                       p.full_name, c.certificate_number, e.event_name, e.start_date, e.end_date
                FROM notification_logs nl
                JOIN participants p ON p.id = nl.participant_id
                JOIN certificates c ON c.id = nl.certificate_id
                JOIN events e ON e.id = c.event_id
                LEFT JOIN attendance a ON a.event_id = c.event_id AND a.participant_id = c.participant_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY nl.created_at DESC';
        return Database::fetchAll($sql, $params);
    }

    private function exportCsv(string $type, array $rows): void
    {
        $filename = 'kismec_report_' . $type . '_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        if (empty($rows)) {
            fputcsv($out, ['No records found']);
            fclose($out);
            return;
        }

        // Mask IC numbers in CSV exports for PDPA compliance
        $headers = array_keys($rows[0]);
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            if (isset($row['ic_number_normalized'])) {
                $row['ic_number_normalized'] = Security::maskIc($row['ic_number_normalized']);
            }
            fputcsv($out, array_values($row));
        }
        fclose($out);
    }
}
