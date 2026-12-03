<?php
use App\Helpers\Security;
use App\Helpers\View;

$reportTypes = [
    'participation' => 'Event Participation Report',
    'attendance' => 'Participant Attendance Report',
    'certificates' => 'Certificate Issuance Report',
    'email' => 'Email Notification Report',
    'whatsapp' => 'WhatsApp Notification Report',
];

$csvQuery = http_build_query(array_merge($_GET, ['type' => $type, 'export' => 'csv']));
?>
<div class="glass-card p-3 p-md-4 mb-4 no-print">
    <form method="get" action="<?= View::url('reports/index.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Report Type</label>
            <select name="type" class="form-select" onchange="this.form.submit()">
                <?php foreach ($reportTypes as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= Security::e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Event</label>
            <select name="event_id" class="form-select">
                <option value="0">All Events</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= (int) $ev['id'] ?>" <?= $filters['event_id'] === (int) $ev['id'] ? 'selected' : '' ?>>
                        <?= Security::e($ev['event_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Event Date</label>
            <input type="date" name="event_date" class="form-control" value="<?= Security::e($filters['event_date']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Participant Name</label>
            <input type="text" name="participant_name" class="form-control" value="<?= Security::e($filters['participant_name']) ?>" placeholder="Name...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Attendance</label>
            <select name="attendance_status" class="form-select">
                <option value="">All</option>
                <option value="Present" <?= $filters['attendance_status'] === 'Present' ? 'selected' : '' ?>>Present</option>
                <option value="Absent" <?= $filters['attendance_status'] === 'Absent' ? 'selected' : '' ?>>Absent</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Certificate</label>
            <select name="certificate_status" class="form-select">
                <option value="">All</option>
                <option value="issued" <?= $filters['certificate_status'] === 'issued' ? 'selected' : '' ?>>Issued</option>
                <option value="not_issued" <?= $filters['certificate_status'] === 'not_issued' ? 'selected' : '' ?>>Not Issued</option>
            </select>
        </div>
        <div class="col-md-10 d-flex flex-wrap gap-2 justify-content-end">
            <button type="submit" class="btn btn-kismec btn-sm"><i class="bi bi-funnel me-1"></i>Apply Filters</button>
            <a href="<?= View::url('reports/index.php?type=' . urlencode($type)) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            <a href="<?= View::url('reports/index.php?' . $csvQuery) ?>" class="btn btn-success btn-sm"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
        </div>
    </form>
</div>

<div class="glass-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0"><?= Security::e($reportTypes[$type]) ?></h2>
        <span class="badge bg-primary-subtle text-primary-emphasis"><?= count($rows) ?> record(s)</span>
    </div>

    <div class="table-responsive">
        <table class="table table-glass table-sm align-middle">
            <?php if ($type === 'participation'): ?>
                <thead><tr><th>Event</th><th>Date</th><th>Location</th><th>Status</th><th>Registered</th><th>Present</th><th>Absent</th><th>Certificates</th></tr></thead>
                <tbody>
                <?php if (empty($rows)): ?><tr><td colspan="8" class="text-center text-muted py-4">No data found.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= Security::e($r['event_name']) ?></td>
                        <td><?= Security::e(Security::formatEventDateRange($r['start_date'], $r['end_date'], 'd M Y')) ?></td>
                        <td><?= Security::e($r['location'] ?: '-') ?></td>
                        <td><?= Security::e($r['event_status']) ?></td>
                        <td><?= (int) $r['total_registered'] ?></td>
                        <td><?= (int) $r['total_present'] ?></td>
                        <td><?= (int) $r['total_absent'] ?></td>
                        <td><?= (int) $r['total_certificates'] ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            <?php elseif ($type === 'attendance'): ?>
                <thead><tr><th>Event</th><th>Date</th><th>Participant</th><th>Masked IC</th><th>Status</th><th>Certificate</th></tr></thead>
                <tbody>
                <?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No data found.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?= Security::e($r['event_name']) ?></td>
                        <td><?= Security::e(Security::formatEventDateRange($r['start_date'], $r['end_date'], 'd M Y')) ?></td>
                        <td class="fw-semibold"><?= Security::e($r['full_name']) ?></td>
                        <td><code><?= Security::e(Security::maskIc($r['ic_number_normalized'])) ?></code></td>
                        <td><span class="badge bg-<?= $r['attendance_status'] === 'Present' ? 'success' : 'secondary' ?>"><?= Security::e($r['attendance_status']) ?></span></td>
                        <td><code><?= Security::e($r['certificate_number']) ?></code></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            <?php elseif ($type === 'certificates'): ?>
                <thead><tr><th>Certificate Ref</th><th>Participant</th><th>Masked IC</th><th>Event</th><th>Event Date</th><th>Issued At</th></tr></thead>
                <tbody>
                <?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No data found.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><code><?= Security::e($r['certificate_number']) ?></code></td>
                        <td class="fw-semibold"><?= Security::e($r['full_name']) ?></td>
                        <td><code><?= Security::e(Security::maskIc($r['ic_number_normalized'])) ?></code></td>
                        <td><?= Security::e($r['event_name']) ?></td>
                        <td><?= Security::e(Security::formatEventDateRange($r['start_date'], $r['end_date'], 'd M Y')) ?></td>
                        <td><?= Security::e(date('d M Y H:i', strtotime($r['generated_at']))) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            <?php else: ?>
                <thead><tr><th>Participant</th><th>Certificate Ref</th><th>Event</th><th>Recipient</th><th>Status</th><th>Sent At</th></tr></thead>
                <tbody>
                <?php if (empty($rows)): ?><tr><td colspan="6" class="text-center text-muted py-4">No data found.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td class="fw-semibold"><?= Security::e($r['full_name']) ?></td>
                        <td><code><?= Security::e($r['certificate_number']) ?></code></td>
                        <td><?= Security::e($r['event_name']) ?></td>
                        <td><?= Security::e($r['recipient']) ?></td>
                        <td><span class="badge bg-<?= $r['status'] === 'sent' ? 'success' : ($r['status'] === 'failed' ? 'danger' : 'warning text-dark') ?>"><?= Security::e(ucfirst($r['status'])) ?></span></td>
                        <td><?= Security::e($r['sent_at'] ?: $r['created_at']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </div>
</div>
