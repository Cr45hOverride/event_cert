<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AttendanceModel;
use App\Models\AuditLogModel;
use App\Models\EventModel;
use App\Models\ParticipantModel;
use App\Services\CertificateService;

class AttendanceController
{
    public function index(): void
    {
        AuthMiddleware::requirePermission('attendance');

        $events = EventModel::allForDropdown();
        $eventId = (int) ($_GET['event_id'] ?? ($events[0]['id'] ?? 0));
        $selectedEvent = $eventId > 0 ? EventModel::find($eventId) : null;
        $attendanceList = $selectedEvent ? AttendanceModel::listByEvent($eventId) : [];
        $allParticipants = ParticipantModel::allForSelect();

        View::render('attendance/index', [
            'pageTitle' => 'Event Attendance',
            'pageSubtitle' => 'Register participants and mark Present / Absent status',
            'activeNav' => 'attendance',
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'attendanceList' => $attendanceList,
            'allParticipants' => $allParticipants,
        ], 'layouts/admin');
    }

    public function handlePost(): void
    {
        $user = AuthMiddleware::requirePermission('attendance');
        Security::requireCsrf();

        $action = (string) ($_POST['action'] ?? '');
        $eventId = (int) ($_POST['event_id'] ?? 0);

        if ($eventId <= 0 || !EventModel::find($eventId)) {
            Session::setFlash('error', 'Please select a valid event.');
            View::redirect('attendance/index.php');
        }

        if ($action === 'add_existing') {
            $participantId = (int) ($_POST['participant_id'] ?? 0);
            $status = ($_POST['attendance_status'] ?? 'Present') === 'Present' ? 'Present' : 'Absent';

            if ($participantId <= 0 || !ParticipantModel::find($participantId)) {
                Session::setFlash('error', 'Please select a valid participant.');
                View::redirect('attendance/index.php?event_id=' . $eventId);
            }

            if (AttendanceModel::exists($eventId, $participantId)) {
                Session::setFlash('warning', 'This participant is already registered for the selected event.');
                View::redirect('attendance/index.php?event_id=' . $eventId);
            }

            $attId = AttendanceModel::register($eventId, $participantId, $status);
            AuditLogModel::record((int) $user['id'], 'REGISTER', 'attendance', $attId, "Registered participant #{$participantId} to event #{$eventId} ({$status})");
            if ($status === 'Present') {
                $this->autoIssueCertificate($eventId, $participantId, (int) $user['id']);
            }
            Session::setFlash('success', 'Participant added to event attendance.' . ($status === 'Present' ? ' Certificate generated.' : ''));
        } elseif ($action === 'register_new') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $icNumber = trim((string) ($_POST['ic_number'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $status = ($_POST['attendance_status'] ?? 'Present') === 'Present' ? 'Present' : 'Absent';

            $icNorm = Security::normalizeIc($icNumber);
            if ($fullName === '' || !Security::isValidMalaysianIc($icNorm)) {
                Session::setFlash('error', 'Valid full name and 12-digit Malaysian IC number (xxxxxx-xx-xxxx) are required.');
                View::redirect('attendance/index.php?event_id=' . $eventId);
            }
            if ($phone !== '' && !Security::isValidMalaysianPhone($phone)) {
                Session::setFlash('error', 'Please enter a valid Malaysian phone number with hyphen (e.g. 019-4090980).');
                View::redirect('attendance/index.php?event_id=' . $eventId);
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Session::setFlash('error', 'Invalid email address format.');
                View::redirect('attendance/index.php?event_id=' . $eventId);
            }

            $existing = ParticipantModel::findByNormalizedIc($icNorm);
            if ($existing) {
                $participantId = (int) $existing['id'];
            } else {
                $participantId = ParticipantModel::create([
                    'full_name' => $fullName,
                    'ic_number' => $icNumber,
                    'phone' => $phone,
                    'email' => $email,
                ]);
                AuditLogModel::record((int) $user['id'], 'CREATE', 'participants', $participantId, 'Registered new participant via attendance: ' . $fullName);
            }

            if (AttendanceModel::exists($eventId, $participantId)) {
                Session::setFlash('warning', 'Participant is already registered for this event.');
                View::redirect('attendance/index.php?event_id=' . $eventId);
            }

            $attId = AttendanceModel::register($eventId, $participantId, $status);
            AuditLogModel::record((int) $user['id'], 'REGISTER', 'attendance', $attId, "Registered participant #{$participantId} to event #{$eventId} ({$status})");
            if ($status === 'Present') {
                $this->autoIssueCertificate($eventId, $participantId, (int) $user['id']);
            }
            Session::setFlash('success', 'Participant registered and added to attendance list.' . ($status === 'Present' ? ' Certificate generated.' : ''));
        } elseif ($action === 'mark_status') {
            $attId = (int) ($_POST['attendance_id'] ?? 0);
            $status = ($_POST['attendance_status'] ?? '') === 'Present' ? 'Present' : 'Absent';
            $att = AttendanceModel::find($attId);
            if ($att && (int) $att['event_id'] === $eventId) {
                AttendanceModel::updateStatus($attId, $status);
                AuditLogModel::record((int) $user['id'], 'MARK_ATTENDANCE', 'attendance', $attId, "Marked attendance #{$attId} as {$status}");
                if ($status === 'Present') {
                    $this->autoIssueCertificate($eventId, (int) $att['participant_id'], (int) $user['id']);
                }
                Session::setFlash('success', 'Attendance status updated to ' . $status . ($status === 'Present' ? ' and certificate generated.' : '.'));
            }
        } elseif ($action === 'bulk_present') {
            $ids = $_POST['attendance_ids'] ?? [];
            $count = 0;
            if (is_array($ids)) {
                foreach ($ids as $rawId) {
                    $attId = (int) $rawId;
                    $att = AttendanceModel::find($attId);
                    if ($att && (int) $att['event_id'] === $eventId) {
                        AttendanceModel::updateStatus($attId, 'Present');
                        $this->autoIssueCertificate($eventId, (int) $att['participant_id'], (int) $user['id']);
                        $count++;
                    }
                }
            }
            if ($count > 0) {
                AuditLogModel::record((int) $user['id'], 'BULK_PRESENT', 'attendance', $eventId, "Marked {$count} participants Present for event #{$eventId}");
                Session::setFlash('success', "Marked {$count} participant(s) as Present and generated certificates.");
            } else {
                Session::setFlash('warning', 'No participants selected.');
            }
        } elseif ($action === 'remove') {
            $attId = (int) ($_POST['attendance_id'] ?? 0);
            $att = AttendanceModel::find($attId);
            if (!$att || (int) $att['event_id'] !== $eventId) {
                Session::setFlash('error', 'Attendance record not found.');
            } elseif (AttendanceModel::hasCertificate($attId) && !AuthMiddleware::isSuperAdmin()) {
                Session::setFlash('error', 'Cannot remove participant because a certificate has already been issued.');
            } else {
                $pdo = Database::getConnection();
                $pdo->beginTransaction();
                try {
                    if (AttendanceModel::hasCertificate($attId)) {
                        $certs = Database::fetchAll(
                            'SELECT id, pdf_path FROM certificates WHERE event_id = ? AND participant_id = ?',
                            [(int) $att['event_id'], (int) $att['participant_id']]
                        );
                        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
                        $certDir = $appConfig['storage_path'] . '/certificates';
                        foreach ($certs as $c) {
                            if (!empty($c['pdf_path'])) {
                                $file = $certDir . '/' . basename((string) $c['pdf_path']);
                                if (is_file($file)) {
                                    @unlink($file);
                                }
                            }
                        }
                        Database::execute(
                            'DELETE FROM certificates WHERE event_id = ? AND participant_id = ?',
                            [(int) $att['event_id'], (int) $att['participant_id']]
                        );
                    }
                    AttendanceModel::remove($attId);
                    $pdo->commit();
                    AuditLogModel::record((int) $user['id'], 'REMOVE', 'attendance', $attId, "Removed attendance #{$attId} from event #{$eventId}");
                    Session::setFlash('success', 'Attendance record removed.');
                } catch (\Throwable $e) {
                    $pdo->rollBack();
                    error_log('Remove attendance error: ' . $e->getMessage());
                    Session::setFlash('error', 'Unable to remove attendance record.');
                }
            }
        }

        View::redirect('attendance/index.php?event_id=' . $eventId);
    }

    private function autoIssueCertificate(int $eventId, int $participantId, int $adminUserId): void
    {
        try {
            (new CertificateService())->issueForParticipant($eventId, $participantId, $adminUserId, true);
        } catch (\Throwable $e) {
            error_log('Auto-issue certificate error: ' . $e->getMessage());
        }
    }
}
