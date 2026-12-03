<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;

class DashboardController
{
    public function index(): void
    {
        AuthMiddleware::requireAuth();

        $stats = [
            'total_events' => (int) (Database::fetch('SELECT COUNT(*) AS c FROM events')['c'] ?? 0),
            'total_participants' => (int) (Database::fetch('SELECT COUNT(*) AS c FROM participants')['c'] ?? 0),
            'total_attendance' => (int) (Database::fetch("SELECT COUNT(*) AS c FROM attendance WHERE attendance_status = 'Present'")['c'] ?? 0),
            'total_certificates' => (int) (Database::fetch("SELECT COUNT(*) AS c FROM certificates WHERE status = 'active'")['c'] ?? 0),
            'total_emails_sent' => (int) (Database::fetch("SELECT COUNT(*) AS c FROM notification_logs WHERE notification_type = 'email' AND status = 'sent'")['c'] ?? 0),
            'total_whatsapp_sent' => (int) (Database::fetch("SELECT COUNT(*) AS c FROM notification_logs WHERE notification_type = 'whatsapp' AND status = 'sent'")['c'] ?? 0),
            'failed_notifications' => (int) (Database::fetch("SELECT COUNT(*) AS c FROM notification_logs WHERE status = 'failed'")['c'] ?? 0),
        ];

        $recentEvents = Database::fetchAll(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.id) AS registered_count,
                    (SELECT COUNT(*) FROM certificates c WHERE c.event_id = e.id AND c.status = 'active') AS cert_count
             FROM events e
             ORDER BY e.start_date DESC, e.id DESC
             LIMIT 5"
        );

        $recentCertificates = Database::fetchAll(
            'SELECT c.certificate_number, c.generated_at, p.full_name, e.event_name
             FROM certificates c
             JOIN participants p ON p.id = c.participant_id
             JOIN events e ON e.id = c.event_id
             ORDER BY c.generated_at DESC, c.id DESC
             LIMIT 6'
        );

        $recentRegistrations = Database::fetchAll(
            'SELECT a.created_at, a.attendance_status, p.full_name, e.event_name
             FROM attendance a
             JOIN participants p ON p.id = a.participant_id
             JOIN events e ON e.id = a.event_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 6'
        );

        $recentNotifications = Database::fetchAll(
            'SELECT nl.notification_type, nl.status, nl.recipient, nl.created_at, p.full_name
             FROM notification_logs nl
             JOIN participants p ON p.id = nl.participant_id
             ORDER BY nl.created_at DESC, nl.id DESC
             LIMIT 6'
        );

        // Charts: Events by month (last 12 months)
        $eventsByMonth = Database::fetchAll(
            "SELECT DATE_FORMAT(start_date, '%Y-%m') AS ym, COUNT(*) AS cnt
             FROM events
             WHERE start_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY ym
             ORDER BY ym ASC"
        );

        // Charts: Certificates issued by month
        $certsByMonth = Database::fetchAll(
            "SELECT DATE_FORMAT(generated_at, '%Y-%m') AS ym, COUNT(*) AS cnt
             FROM certificates
             WHERE generated_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY ym
             ORDER BY ym ASC"
        );

        // Charts: Attendance by event (top 6 recent events)
        $attendanceByEvent = Database::fetchAll(
            "SELECT e.event_name,
                    SUM(CASE WHEN a.attendance_status = 'Present' THEN 1 ELSE 0 END) AS present_cnt,
                    SUM(CASE WHEN a.attendance_status = 'Absent' THEN 1 ELSE 0 END) AS absent_cnt
             FROM events e
             LEFT JOIN attendance a ON a.event_id = e.id
             GROUP BY e.id, e.event_name, e.start_date
             ORDER BY e.start_date DESC
             LIMIT 6"
        );

        View::render('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'pageSubtitle' => 'KISMEC Certificate Management Overview',
            'activeNav' => 'dashboard',
            'stats' => $stats,
            'recentEvents' => $recentEvents,
            'recentCertificates' => $recentCertificates,
            'recentRegistrations' => $recentRegistrations,
            'recentNotifications' => $recentNotifications,
            'eventsByMonth' => $eventsByMonth,
            'certsByMonth' => $certsByMonth,
            'attendanceByEvent' => array_reverse($attendanceByEvent),
        ], 'layouts/admin');
    }
}
