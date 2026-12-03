<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AttendanceModel;
use App\Models\AuditLogModel;
use App\Models\EventModel;

class EventController
{
    public function index(): void
    {
        AuthMiddleware::requirePermission('events');

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        ];

        $events = EventModel::list($filters);

        View::render('events/index', [
            'pageTitle' => 'Events Management',
            'pageSubtitle' => 'Create, schedule, and manage KISMEC training events',
            'activeNav' => 'events',
            'events' => $events,
            'filters' => $filters,
        ], 'layouts/admin');
    }

    public function createForm(): void
    {
        AuthMiddleware::requirePermission('events');
        View::render('events/form', [
            'pageTitle' => 'Create Event',
            'activeNav' => 'events',
            'event' => null,
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $user = AuthMiddleware::requirePermission('events');
        Security::requireCsrf();

        $data = $this->validateEventInput();
        if ($data === null) {
            View::redirect('events/create.php');
        }

        $id = EventModel::create($data, (int) $user['id']);
        AuditLogModel::record((int) $user['id'], 'CREATE', 'events', $id, 'Created event: ' . $data['event_name']);

        Session::setFlash('success', 'Event created successfully.');
        View::redirect('events/index.php');
    }

    public function editForm(int $id): void
    {
        AuthMiddleware::requirePermission('events');
        $event = EventModel::find($id);
        if (!$event) {
            Session::setFlash('error', 'Event not found.');
            View::redirect('events/index.php');
        }

        View::render('events/form', [
            'pageTitle' => 'Edit Event',
            'activeNav' => 'events',
            'event' => $event,
        ], 'layouts/admin');
    }

    public function update(int $id): void
    {
        $user = AuthMiddleware::requirePermission('events');
        Security::requireCsrf();

        $event = EventModel::find($id);
        if (!$event) {
            Session::setFlash('error', 'Event not found.');
            View::redirect('events/index.php');
        }

        $data = $this->validateEventInput();
        if ($data === null) {
            View::redirect('events/edit.php?id=' . $id);
        }

        EventModel::update($id, $data);

        // Invalidate cached PDFs for this event so updated name/dates/location appear on next download
        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $certDir = $appConfig['storage_path'] . '/certificates';
        $certs = \App\Helpers\Database::fetchAll('SELECT pdf_path FROM certificates WHERE event_id = ?', [$id]);
        foreach ($certs as $c) {
            if (!empty($c['pdf_path'])) {
                $file = $certDir . '/' . basename((string) $c['pdf_path']);
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }

        AuditLogModel::record((int) $user['id'], 'UPDATE', 'events', $id, 'Updated event: ' . $data['event_name']);

        Session::setFlash('success', 'Event updated successfully.');
        View::redirect('events/index.php');
    }

    public function view(int $id): void
    {
        AuthMiddleware::requirePermission('events');
        $event = EventModel::find($id);
        if (!$event) {
            Session::setFlash('error', 'Event not found.');
            View::redirect('events/index.php');
        }

        $participants = AttendanceModel::listByEvent($id);

        View::render('events/view', [
            'pageTitle' => $event['event_name'],
            'pageSubtitle' => 'Event details, registered participants, and certificate status',
            'activeNav' => 'events',
            'event' => $event,
            'participants' => $participants,
        ], 'layouts/admin');
    }

    public function delete(int $id): void
    {
        $user = AuthMiddleware::requirePermission('events');
        Security::requireCsrf();

        $event = EventModel::find($id);
        if (!$event) {
            Session::setFlash('error', 'Event not found.');
            View::redirect('events/index.php');
        }

        if (EventModel::hasCertificates($id)) {
            Session::setFlash('error', 'Cannot delete event because certificates have already been issued for it.');
            View::redirect('events/index.php');
        }

        EventModel::delete($id);
        AuditLogModel::record((int) $user['id'], 'DELETE', 'events', $id, 'Deleted event: ' . $event['event_name']);

        Session::setFlash('success', 'Event deleted successfully.');
        View::redirect('events/index.php');
    }

    private function validateEventInput(): ?array
    {
        $name = trim((string) ($_POST['event_name'] ?? ''));
        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        $endDate = trim((string) ($_POST['end_date'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $status = trim((string) ($_POST['status'] ?? 'Active'));

        if ($name === '' || mb_strlen($name) > 200) {
            Session::setFlash('error', 'Event name is required (max 200 characters).');
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            Session::setFlash('error', 'Please provide valid Start Date and End Date (YYYY-MM-DD).');
            return null;
        }
        if ($endDate < $startDate) {
            Session::setFlash('error', 'End Date must be equal to or greater than Start Date.');
            return null;
        }
        if (!in_array($status, ['Active', 'Completed', 'Cancelled'], true)) {
            $status = 'Active';
        }

        return [
            'event_name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'description' => $description,
            'location' => mb_substr($location, 0, 191),
            'status' => $status,
        ];
    }
}
