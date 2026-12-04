<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\ParticipantModel;

class ParticipantController
{
    public function index(): void
    {
        AuthMiddleware::requirePermission('participants');

        $search = trim((string) ($_GET['search'] ?? ''));
        $participants = ParticipantModel::list($search);

        View::render('participants/index', [
            'pageTitle' => 'Participants',
            'pageSubtitle' => 'Manage participant profiles across all KISMEC events',
            'activeNav' => 'participants',
            'participants' => $participants,
            'search' => $search,
        ], 'layouts/admin');
    }

    public function createForm(): void
    {
        AuthMiddleware::requirePermission('participants');
        View::render('participants/form', [
            'pageTitle' => 'Register Participant',
            'activeNav' => 'participants',
            'participant' => null,
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $user = AuthMiddleware::requirePermission('participants');
        Security::requireCsrf();

        $data = $this->validateInput();
        if ($data === null) {
            View::redirect('participants/create.php');
        }

        $icNorm = Security::normalizeIc($data['ic_number']);
        if (ParticipantModel::findByNormalizedIc($icNorm) !== null) {
            Session::setFlash('error', 'A participant with this IC number already exists.');
            View::redirect('participants/create.php');
        }

        $id = ParticipantModel::create($data);
        AuditLogModel::record((int) $user['id'], 'CREATE', 'participants', $id, 'Created participant: ' . $data['full_name']);

        Session::setFlash('success', 'Participant registered successfully.');
        View::redirect('participants/index.php');
    }

    public function editForm(int $id): void
    {
        AuthMiddleware::requirePermission('participants');
        $participant = ParticipantModel::find($id);
        if (!$participant) {
            Session::setFlash('error', 'Participant not found.');
            View::redirect('participants/index.php');
        }

        View::render('participants/form', [
            'pageTitle' => 'Edit Participant',
            'activeNav' => 'participants',
            'participant' => $participant,
        ], 'layouts/admin');
    }

    public function update(int $id): void
    {
        $user = AuthMiddleware::requirePermission('participants');
        Security::requireCsrf();

        $participant = ParticipantModel::find($id);
        if (!$participant) {
            Session::setFlash('error', 'Participant not found.');
            View::redirect('participants/index.php');
        }

        $data = $this->validateInput();
        if ($data === null) {
            View::redirect('participants/edit.php?id=' . $id);
        }

        $icNorm = Security::normalizeIc($data['ic_number']);
        $existing = ParticipantModel::findByNormalizedIc($icNorm);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            Session::setFlash('error', 'Another participant already uses this IC number.');
            View::redirect('participants/edit.php?id=' . $id);
        }

        ParticipantModel::update($id, $data);
        AuditLogModel::record((int) $user['id'], 'UPDATE', 'participants', $id, 'Updated participant: ' . $data['full_name']);

        Session::setFlash('success', 'Participant updated successfully.');
        View::redirect('participants/index.php');
    }

    public function view(int $id): void
    {
        AuthMiddleware::requirePermission('participants');
        $participant = ParticipantModel::find($id);
        if (!$participant) {
            Session::setFlash('error', 'Participant not found.');
            View::redirect('participants/index.php');
        }

        $events = ParticipantModel::getAttendedEvents($id);
        $certificates = ParticipantModel::getCertificates($id);

        View::render('participants/view', [
            'pageTitle' => $participant['full_name'],
            'pageSubtitle' => 'Participant profile, attended events, and certificates',
            'activeNav' => 'participants',
            'participant' => $participant,
            'events' => $events,
            'certificates' => $certificates,
        ], 'layouts/admin');
    }

    public function delete(int $id): void
    {
        $user = AuthMiddleware::requirePermission('participants');
        Security::requireCsrf();

        $participant = ParticipantModel::find($id);
        if (!$participant) {
            Session::setFlash('error', 'Participant not found.');
            View::redirect('participants/index.php');
        }

        if (ParticipantModel::hasDependencies($id)) {
            Session::setFlash('error', 'Cannot delete participant with existing event attendance or certificate records.');
            View::redirect('participants/index.php');
        }

        ParticipantModel::delete($id);
        AuditLogModel::record((int) $user['id'], 'DELETE', 'participants', $id, 'Deleted participant: ' . $participant['full_name']);

        Session::setFlash('success', 'Participant deleted successfully.');
        View::redirect('participants/index.php');
    }

    private function validateInput(): ?array
    {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $icNumber = trim((string) ($_POST['ic_number'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $edu = ParticipantModel::validateEducation(
            $_POST['education_status'] ?? null,
            $_POST['field_of_study'] ?? null,
            false
        );

        if ($fullName === '' || mb_strlen($fullName) > 160) {
            Session::setFlash('error', 'Full name is required (max 160 characters).');
            return null;
        }
        $icNorm = Security::normalizeIc($icNumber);
        if ($icNorm === '' || !Security::isValidMalaysianIc($icNorm)) {
            Session::setFlash('error', 'Please enter a valid 12-digit Malaysian IC number in format xxxxxx-xx-xxxx.');
            return null;
        }
        if ($phone !== '' && !Security::isValidMalaysianPhone($phone)) {
            Session::setFlash('error', 'Please enter a valid Malaysian phone number with hyphen (e.g. 019-4090980).');
            return null;
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('error', 'Please enter a valid email address.');
            return null;
        }
        if ($edu['error'] !== null) {
            Session::setFlash('error', $edu['error']);
            return null;
        }

        return [
            'full_name' => $fullName,
            'ic_number' => $icNumber,
            'phone' => mb_substr($phone, 0, 30),
            'email' => mb_substr($email, 0, 191),
            'education_status' => $edu['education_status'],
            'field_of_study' => $edu['field_of_study'],
        ];
    }
}
