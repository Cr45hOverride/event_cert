<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\RateLimiter;
use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\AttendanceModel;
use App\Models\AuditLogModel;
use App\Models\CertificateModel;
use App\Models\EventModel;
use App\Models\ParticipantModel;
use App\Services\CertificateService;

class GuestController
{
    public function index(): void
    {
        $participant = null;
        $certificates = [];
        $searched = false;
        $notFoundMessage = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::requireCsrf();

            $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
            $rl = $appConfig['rate_limit'];
            $rateKey = 'guest_ic_' . hash('sha256', Security::clientIp());

            if (!RateLimiter::checkAndIncrement($rateKey, $rl['max_attempts'], $rl['window_seconds'], $rl['block_seconds'])) {
                Session::setFlash('error', 'Too many lookup attempts. Please wait a few minutes before trying again.');
                View::redirect('cert.php');
            }

            $rawIc = trim((string) ($_POST['ic_number'] ?? ''));
            $icNorm = Security::normalizeIc($rawIc);

            if ($icNorm === '' || !Security::isValidMalaysianIc($icNorm)) {
                Session::setFlash('error', 'Please enter a valid 12-digit Malaysian IC number (with or without hyphens).');
                View::redirect('cert.php');
            }

            $searched = true;
            $participant = ParticipantModel::findByNormalizedIc($icNorm);

            if ($participant) {
                $rows = Database::fetchAll(
                    "SELECT c.id, c.certificate_number, c.generated_at, e.event_name, e.start_date, e.end_date, e.location
                     FROM certificates c
                     JOIN events e ON e.id = c.event_id
                     WHERE c.participant_id = ? AND c.status = 'active'
                     ORDER BY e.start_date DESC, c.generated_at DESC",
                    [(int) $participant['id']]
                );

                // Issue short-lived opaque download tokens (never expose DB IDs or IC numbers)
                foreach ($rows as $row) {
                    $row['download_token'] = CertificateModel::createDownloadToken((int) $row['id'], 1);
                    $certificates[] = $row;
                }
            }

            if (empty($certificates)) {
                $notFoundMessage = 'No certificates were found for the IC number provided. Please verify your IC number or contact KISMEC.';
            }
        }

        View::render('guest/index', [
            'pageTitle' => 'KISMEC Digital Certificate Portal',
            'participant' => $participant,
            'certificates' => $certificates,
            'searched' => $searched,
            'notFoundMessage' => $notFoundMessage,
        ], 'layouts/guest');
    }

    public function register(): void
    {
        $activeEvents = Database::fetchAll(
            "SELECT id, event_name, start_date, end_date, location FROM events WHERE status = 'Active' ORDER BY start_date ASC, id DESC"
        );

        $step = 'check_ic';
        $checkedIc = '';
        $existingParticipant = null;
        $registeredEventIds = [];
        $successMessage = null;
        $issuedCertificate = null;
        $downloadToken = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::requireCsrf();

            $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
            $rl = $appConfig['rate_limit'];
            $rateKey = 'guest_reg_' . hash('sha256', Security::clientIp());

            if (!RateLimiter::checkAndIncrement($rateKey, $rl['max_attempts'], $rl['window_seconds'], $rl['block_seconds'])) {
                Session::setFlash('error', 'Too many registration attempts. Please wait a few minutes before trying again.');
                View::redirect('index.php');
            }

            $action = (string) ($_POST['action'] ?? 'check_ic');

            if ($action === 'check_ic') {
                $rawIc = trim((string) ($_POST['ic_number'] ?? ''));
                $icNorm = Security::normalizeIc($rawIc);

                if ($icNorm === '' || !Security::isValidMalaysianIc($icNorm)) {
                    Session::setFlash('error', 'Please enter a valid 12-digit Malaysian IC number in format xxxxxx-xx-xxxx.');
                    View::redirect('index.php');
                }

                $checkedIc = Security::formatIc($icNorm);
                $existingParticipant = ParticipantModel::findByNormalizedIc($icNorm);

                if ($existingParticipant) {
                    Session::start();
                    $_SESSION['guest_reg_ic'] = $icNorm;
                    $step = 'existing_select_event';
                    $rows = Database::fetchAll(
                        'SELECT event_id FROM attendance WHERE participant_id = ?',
                        [(int) $existingParticipant['id']]
                    );
                    $registeredEventIds = array_map(static fn (array $r): int => (int) $r['event_id'], $rows);
                } else {
                    $step = 'new_participant';
                }
            } elseif ($action === 'register_existing') {
                Session::start();
                $icNorm = (string) ($_SESSION['guest_reg_ic'] ?? '');
                $eventId = (int) ($_POST['event_id'] ?? 0);

                $existingParticipant = $icNorm !== '' ? ParticipantModel::findByNormalizedIc($icNorm) : null;
                if (!$existingParticipant) {
                    Session::setFlash('error', 'Session expired. Please enter your IC number again.');
                    View::redirect('index.php');
                }

                $event = EventModel::find($eventId);
                if (!$event || $event['status'] !== 'Active') {
                    Session::setFlash('error', 'Please select a valid active event.');
                    $step = 'existing_select_event';
                    $checkedIc = Security::formatIc($icNorm);
                } else {
                    $participantId = (int) $existingParticipant['id'];
                    if (AttendanceModel::exists($eventId, $participantId)) {
                        Session::setFlash('error', 'You are already registered for "' . $event['event_name'] . '". Retrieve your certificate below.');
                        View::redirect('cert.php');
                    }

                    $attId = AttendanceModel::register($eventId, $participantId, 'Present');
                    AuditLogModel::record(
                        null,
                        'GUEST_REGISTER',
                        'attendance',
                        $attId,
                        "Returning guest registered (Present) for event #{$eventId} ({$event['event_name']})"
                    );

                    try {
                        $issuedCertificate = (new CertificateService())->issueForParticipant($eventId, $participantId, null, true);
                        $downloadToken = CertificateModel::createDownloadToken((int) $issuedCertificate['id'], 1);
                        $successMessage = 'Welcome back, ' . $existingParticipant['full_name'] . '! Your registration for "' . $event['event_name'] . '" is confirmed (Present) and your certificate is ready.';
                    } catch (\Throwable $e) {
                        error_log('Guest registration certificate error: ' . $e->getMessage());
                        $successMessage = 'Welcome back, ' . $existingParticipant['full_name'] . '! Your registration for "' . $event['event_name'] . '" is confirmed (Present). Please retrieve your certificate shortly via Retrieve Certificate.';
                    }
                    unset($_SESSION['guest_reg_ic']);
                    $step = 'done';
                }
            } elseif ($action === 'register_new') {
                $eventId = (int) ($_POST['event_id'] ?? 0);
                $fullName = trim((string) ($_POST['full_name'] ?? ''));
                $icNumber = trim((string) ($_POST['ic_number'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = trim((string) ($_POST['email'] ?? ''));

                $icNorm = Security::normalizeIc($icNumber);
                $checkedIc = Security::formatIc($icNorm);

                $event = EventModel::find($eventId);
                if (!$event || $event['status'] !== 'Active') {
                    Session::setFlash('error', 'Please select a valid active event.');
                    View::redirect('index.php');
                }
                if ($fullName === '' || mb_strlen($fullName) > 160) {
                    Session::setFlash('error', 'Please enter your full name (max 160 characters).');
                    View::redirect('index.php');
                }
                if ($icNorm === '' || !Security::isValidMalaysianIc($icNorm)) {
                    Session::setFlash('error', 'Please enter a valid 12-digit Malaysian IC number in format xxxxxx-xx-xxxx.');
                    View::redirect('index.php');
                }
                if ($phone !== '' && !Security::isValidMalaysianPhone($phone)) {
                    Session::setFlash('error', 'Please enter a valid Malaysian phone number with hyphen (e.g. 019-4090980).');
                    View::redirect('index.php');
                }
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    Session::setFlash('error', 'Please enter a valid email address.');
                    View::redirect('index.php');
                }

                // Safely handle existing IC even if submitted directly
                $existingParticipant = ParticipantModel::findByNormalizedIc($icNorm);
                if ($existingParticipant) {
                    $participantId = (int) $existingParticipant['id'];
                    $displayName = $existingParticipant['full_name'];
                } else {
                    $participantId = ParticipantModel::create([
                        'full_name' => $fullName,
                        'ic_number' => $icNumber,
                        'phone' => mb_substr($phone, 0, 30),
                        'email' => mb_substr($email, 0, 191),
                    ]);
                    $displayName = $fullName;
                }

                if (AttendanceModel::exists($eventId, $participantId)) {
                    Session::setFlash('error', 'You are already registered for "' . $event['event_name'] . '". Retrieve your certificate below.');
                    View::redirect('cert.php');
                }

                $attId = AttendanceModel::register($eventId, $participantId, 'Present');
                AuditLogModel::record(
                    null,
                    'GUEST_REGISTER',
                    'attendance',
                    $attId,
                    "Guest self-registered (Present) for event #{$eventId} ({$event['event_name']})"
                );

                try {
                    $issuedCertificate = (new CertificateService())->issueForParticipant($eventId, $participantId, null, true);
                    $downloadToken = CertificateModel::createDownloadToken((int) $issuedCertificate['id'], 1);
                    $successMessage = 'Thank you, ' . $displayName . '! Your registration for "' . $event['event_name'] . '" is confirmed (Present) and your certificate is ready.';
                } catch (\Throwable $e) {
                    error_log('Guest registration certificate error: ' . $e->getMessage());
                    $successMessage = 'Thank you, ' . $displayName . '! Your registration for "' . $event['event_name'] . '" is confirmed (Present). Please retrieve your certificate shortly via Retrieve Certificate.';
                }
                $step = 'done';
            }
        }

        View::render('guest/register', [
            'pageTitle' => 'Event Registration | KISMEC Digital Certificate Portal',
            'step' => $step,
            'checkedIc' => $checkedIc,
            'existingParticipant' => $existingParticipant,
            'registeredEventIds' => $registeredEventIds,
            'activeEvents' => $activeEvents,
            'successMessage' => $successMessage,
            'issuedCertificate' => $issuedCertificate,
            'downloadToken' => $downloadToken,
        ], 'layouts/guest');
    }
}
