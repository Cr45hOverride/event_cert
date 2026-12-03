<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\CertificateModel;
use App\Models\EventModel;
use App\Services\CertificateService;
use App\Services\EmailService;
use App\Services\WhatsAppService;

class CertificateController
{
    public function index(): void
    {
        AuthMiddleware::requirePermission('certificates');

        $eventId = (int) ($_GET['event_id'] ?? 0);
        $search = trim((string) ($_GET['search'] ?? ''));

        $events = EventModel::allForDropdown();
        $certificates = CertificateModel::list([
            'event_id' => $eventId ?: null,
            'search' => $search,
        ]);

        // Eligible Present participants without certificates yet for selected event
        $eligibleCount = 0;
        if ($eventId > 0) {
            $row = Database::fetch(
                "SELECT COUNT(*) AS c
                 FROM attendance a
                 LEFT JOIN certificates c ON c.event_id = a.event_id AND c.participant_id = a.participant_id
                 WHERE a.event_id = ? AND a.attendance_status = 'Present' AND c.id IS NULL",
                [$eventId]
            );
            $eligibleCount = (int) ($row['c'] ?? 0);
        }

        View::render('certificates/index', [
            'pageTitle' => 'Certificates',
            'pageSubtitle' => 'Generate, regenerate, and manage participant certificates',
            'activeNav' => 'certificates',
            'events' => $events,
            'eventId' => $eventId,
            'search' => $search,
            'certificates' => $certificates,
            'eligibleCount' => $eligibleCount,
        ], 'layouts/admin');
    }

    public function handlePost(): void
    {
        $user = AuthMiddleware::requirePermission('certificates');
        Security::requireCsrf();

        $action = (string) ($_POST['action'] ?? '');
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $service = new CertificateService();

        if ($action === 'generate_event' && $eventId > 0) {
            $sendNotifs = !empty($_POST['send_notifications']);
            $res = $service->issueAllForEvent($eventId, (int) $user['id'], $sendNotifs);
            Session::setFlash('success', "Generated {$res['issued']} certificate(s)." . ($res['errors'] > 0 ? " ({$res['errors']} failed)" : ''));
            View::redirect('certificates/index.php?event_id=' . $eventId);
        } elseif ($action === 'regenerate') {
            $certId = (int) ($_POST['certificate_id'] ?? 0);
            try {
                $cert = $service->regenerate($certId, (int) $user['id']);
                Session::setFlash('success', "Certificate {$cert['certificate_number']} regenerated (v{$cert['template_version']}).");
            } catch (\Throwable $e) {
                Session::setFlash('error', $e->getMessage());
            }
            View::redirect('certificates/index.php' . ($eventId > 0 ? '?event_id=' . $eventId : ''));
        } elseif ($action === 'resend_email') {
            AuthMiddleware::requirePermission('notifications');
            $certId = (int) ($_POST['certificate_id'] ?? 0);
            $cert = CertificateModel::find($certId);
            if ($cert) {
                $res = (new EmailService())->sendCertificateNotification($cert, true);
                AuditLogModel::record((int) $user['id'], 'RESEND_EMAIL', 'notifications', $certId, $res['message']);
                Session::setFlash($res['status'] === 'sent' ? 'success' : 'error', $res['message']);
            }
            View::redirect('certificates/index.php' . ($eventId > 0 ? '?event_id=' . $eventId : ''));
        } elseif ($action === 'resend_whatsapp') {
            AuthMiddleware::requirePermission('notifications');
            $certId = (int) ($_POST['certificate_id'] ?? 0);
            $cert = CertificateModel::find($certId);
            if ($cert) {
                $res = (new WhatsAppService())->sendCertificateNotification($cert, true);
                AuditLogModel::record((int) $user['id'], 'RESEND_WHATSAPP', 'notifications', $certId, $res['message']);
                Session::setFlash($res['status'] === 'sent' ? 'success' : 'warning', $res['message']);
            }
            View::redirect('certificates/index.php' . ($eventId > 0 ? '?event_id=' . $eventId : ''));
        }

        View::redirect('certificates/index.php');
    }

    public function notifications(): void
    {
        AuthMiddleware::requirePermission('notifications');

        $type = trim((string) ($_GET['type'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = ['1=1'];
        $params = [];
        if ($type !== '') {
            $where[] = 'nl.notification_type = ?';
            $params[] = $type;
        }
        if ($status !== '') {
            $where[] = 'nl.status = ?';
            $params[] = $status;
        }

        $logs = Database::fetchAll(
            'SELECT nl.*, p.full_name, c.certificate_number, e.event_name
             FROM notification_logs nl
             JOIN participants p ON p.id = nl.participant_id
             JOIN certificates c ON c.id = nl.certificate_id
             JOIN events e ON e.id = c.event_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY nl.created_at DESC, nl.id DESC
             LIMIT 200',
            $params
        );

        $waConfigured = (new WhatsAppService())->isConfigured();

        View::render('certificates/notifications', [
            'pageTitle' => 'Notification Logs',
            'pageSubtitle' => 'Email & WhatsApp delivery tracking and retry controls',
            'activeNav' => 'notifications',
            'logs' => $logs,
            'type' => $type,
            'status' => $status,
            'waConfigured' => $waConfigured,
        ], 'layouts/admin');
    }

    public function retryNotification(): void
    {
        $user = AuthMiddleware::requirePermission('notifications');
        Security::requireCsrf();

        $certId = (int) ($_POST['certificate_id'] ?? 0);
        $channel = (string) ($_POST['channel'] ?? '');
        $cert = CertificateModel::find($certId);

        if (!$cert) {
            Session::setFlash('error', 'Certificate not found.');
            View::redirect('certificates/notifications.php');
        }

        if ($channel === 'email') {
            $res = (new EmailService())->sendCertificateNotification($cert, true);
            AuditLogModel::record((int) $user['id'], 'RETRY_EMAIL', 'notifications', $certId, $res['message']);
            Session::setFlash($res['status'] === 'sent' ? 'success' : 'error', $res['message']);
        } elseif ($channel === 'whatsapp') {
            $res = (new WhatsAppService())->sendCertificateNotification($cert, true);
            AuditLogModel::record((int) $user['id'], 'RETRY_WHATSAPP', 'notifications', $certId, $res['message']);
            Session::setFlash($res['status'] === 'sent' ? 'success' : 'warning', $res['message']);
        }

        View::redirect('certificates/notifications.php');
    }
}
