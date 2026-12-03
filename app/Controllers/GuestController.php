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
                    "SELECT c.id, c.certificate_number, c.generated_at, e.event_name, e.event_date, e.location
                     FROM certificates c
                     JOIN events e ON e.id = c.event_id
                     WHERE c.participant_id = ? AND c.status = 'active'
                     ORDER BY e.event_date DESC, c.generated_at DESC",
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
            "SELECT id, event_name, event_date, location FROM events WHERE status = 'Active' ORDER BY event_date ASC, id DESC"
        );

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

            $eventId = (int) ($_POST['event_id'] ?? 0);
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $icNumber = trim((string) ($_POST['ic_number'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));

            $event = EventModel::find($eventId);
            if (!$event || $event['status'] !== 'Active') {
                Session::setFlash('error', 'Please select a valid active event.');
                View::redirect('index.php');
            }

            $icNorm = Security::normalizeIc($icNumber);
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

            $existingParticipant = ParticipantModel::findByNormalizedIc($icNorm);
            if ($existingParticipant) {
                $participantId = (int) $existingParticipant['id'];
                ParticipantModel::update($participantId, [
                    'full_name' => $fullName,
                    'ic_number' => $icNumber,
                    'phone' => $phone !== '' ? $phone : ($existingParticipant['phone'] ?? ''),
                    'email' => $email !== '' ? $email : ($existingParticipant['email'] ?? ''),
                ]);
            } else {
                $participantId = ParticipantModel::create([
                    'full_name' => $fullName,
                    'ic_number' => $icNumber,
                    'phone' => mb_substr($phone, 0, 30),
                    'email' => mb_substr($email, 0, 191),
                ]);
            }

            if (AttendanceModel::exists($eventId, $participantId)) {
                Session::setFlash('error', 'You are already registered for "' . $event['event_name'] . '". Please retrieve your certificate below.');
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

            $issuedCertificate = (new CertificateService())->issueForParticipant($eventId, $participantId, null, true);
            $downloadToken = CertificateModel::createDownloadToken((int) $issuedCertificate['id'], 1);

            $successMessage = 'Thank you, ' . $fullName . '! Your registration for "' . $event['event_name'] . '" is confirmed (Present) and your certificate is ready.';
        }

        View::render('guest/register', [
            'pageTitle' => 'Event Registration | KISMEC Digital Certificate Portal',
            'activeEvents' => $activeEvents,
            'successMessage' => $successMessage,
            'issuedCertificate' => $issuedCertificate,
            'downloadToken' => $downloadToken,
        ], 'layouts/guest');
    }
}
