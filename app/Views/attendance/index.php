<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <form method="get" action="<?= View::url('attendance/index.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-9">
            <label for="event_id" class="form-label small fw-semibold">Select Event</label>
            <select name="event_id" id="event_id" class="form-select" onchange="this.form.submit()">
                <?php if (empty($events)): ?>
                    <option value="">-- No events available --</option>
                <?php else: foreach ($events as $ev): ?>
                    <option value="<?= (int) $ev['id'] ?>" <?= ($selectedEvent && (int) $selectedEvent['id'] === (int) $ev['id']) ? 'selected' : '' ?>>
                        <?= Security::e($ev['event_name']) ?> (<?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?> - <?= Security::e($ev['status']) ?>)
                    </option>
                <?php endforeach; endif; ?>
            </select>
        </div>
        <div class="col-md-3">
            <?php if ($selectedEvent): ?>
                <a href="<?= View::url('certificates/index.php?event_id=' . (int) $selectedEvent['id']) ?>" class="btn btn-cyan w-100">
                    <i class="bi bi-award me-1"></i>Generate Certificates
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($selectedEvent): ?>
<div class="row g-3 mb-4">
    <!-- Add Existing Participant -->
    <div class="col-lg-5">
        <div class="glass-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-check me-2 text-primary"></i>Add Existing Participant</h2>
            <form method="post" action="<?= View::url('attendance/index.php') ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="add_existing">
                <input type="hidden" name="event_id" value="<?= (int) $selectedEvent['id'] ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Participant</label>
                    <select name="participant_id" class="form-select" required>
                        <option value="">-- Select Participant --</option>
                        <?php foreach ($allParticipants as $ap): ?>
                            <option value="<?= (int) $ap['id'] ?>">
                                <?= Security::e($ap['full_name']) ?> (<?= Security::e(Security::maskIc($ap['ic_number_normalized'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Initial Status</label>
                    <select name="attendance_status" class="form-select">
                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-kismec btn-sm w-100">
                    <i class="bi bi-plus-circle me-1"></i>Add to Event
                </button>
            </form>
        </div>
    </div>

    <!-- Register New Participant Directly -->
    <div class="col-lg-7">
        <div class="glass-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-plus me-2 text-info"></i>Register New Participant</h2>
            <form method="post" action="<?= View::url('attendance/index.php') ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="register_new">
                <input type="hidden" name="event_id" value="<?= (int) $selectedEvent['id'] ?>">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">IC Number <span class="text-danger">*</span></label>
                        <input type="text" name="ic_number" class="form-control form-control-sm" required maxlength="14" pattern="\d{6}-\d{2}-\d{4}" placeholder="740911-08-5839">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control form-control-sm" maxlength="13" pattern="0\d{1,2}-\d{7,8}" placeholder="019-4090980">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" placeholder="email@example.com">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="attendance_status" class="form-select form-select-sm">
                            <option value="Present">Present</option>
                            <option value="Absent">Absent</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-cyan btn-sm mt-3">
                    <i class="bi bi-person-plus-fill me-1"></i>Register &amp; Add to Event
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Attendance List -->
<div class="glass-card p-3 p-md-4">
    <form method="post" action="<?= View::url('attendance/index.php') ?>" id="bulkAttendanceForm">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="bulk_present">
        <input type="hidden" name="event_id" value="<?= (int) $selectedEvent['id'] ?>">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0">
                Attendance List: <?= Security::e($selectedEvent['event_name']) ?> (<?= count($attendanceList) ?>)
            </h2>
            <?php if (!empty($attendanceList)): ?>
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-check2-all me-1"></i>Mark Selected Present
                </button>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-glass align-middle">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" class="form-check-input" id="selectAllAtt"></th>
                        <th>Participant</th>
                        <th>Masked IC</th>
                        <th>Email / Phone</th>
                        <th>Status</th>
                        <th>Certificate</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($attendanceList)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No participants registered for this event yet.</td></tr>
                <?php else: foreach ($attendanceList as $row): ?>
                    <tr>
                        <td><input type="checkbox" class="form-check-input att-checkbox" name="attendance_ids[]" value="<?= (int) $row['id'] ?>"></td>
                        <td class="fw-semibold"><?= Security::e($row['full_name']) ?></td>
                        <td><code><?= Security::e(Security::maskIc($row['ic_number_normalized'])) ?></code></td>
                        <td class="small">
                            <div><?= Security::e($row['email'] ?: '-') ?></div>
                            <div class="text-muted"><?= Security::e($row['phone'] ?: '-') ?></div>
                        </td>
                        <td>
                            <span class="badge bg-<?= $row['attendance_status'] === 'Present' ? 'success' : 'secondary' ?>">
                                <?= Security::e($row['attendance_status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($row['certificate_number'])): ?>
                                <code><?= Security::e($row['certificate_number']) ?></code>
                            <?php else: ?>
                                <span class="text-muted small">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($row['attendance_status'] !== 'Present'): ?>
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="markSingleAttendance(<?= (int) $row['id'] ?>, 'Present')">
                                    Mark Present
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="markSingleAttendance(<?= (int) $row['id'] ?>, 'Absent')">
                                    Mark Absent
                                </button>
                            <?php endif; ?>
                            <?php if (empty($row['certificate_id']) || \App\Middleware\AuthMiddleware::isSuperAdmin()): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        onclick="removeAttendance(<?= (int) $row['id'] ?>, <?= !empty($row['certificate_id']) ? 'true' : 'false' ?>)"
                                        title="Delete Attendance Record">
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<!-- Hidden helper forms for single actions -->
<form method="post" action="<?= View::url('attendance/index.php') ?>" id="singleMarkForm" class="d-none">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="mark_status">
    <input type="hidden" name="event_id" value="<?= (int) $selectedEvent['id'] ?>">
    <input type="hidden" name="attendance_id" id="singleAttId">
    <input type="hidden" name="attendance_status" id="singleAttStatus">
</form>
<form method="post" action="<?= View::url('attendance/index.php') ?>" id="removeAttForm" class="d-none">
    <?= Security::csrfField() ?>
    <input type="hidden" name="action" value="remove">
    <input type="hidden" name="event_id" value="<?= (int) $selectedEvent['id'] ?>">
    <input type="hidden" name="attendance_id" id="removeAttId">
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('selectAllAtt');
    if (selectAll) {
        selectAll.addEventListener('change', () => {
            document.querySelectorAll('.att-checkbox').forEach(cb => cb.checked = selectAll.checked);
        });
    }
});
function markSingleAttendance(id, status) {
    document.getElementById('singleAttId').value = id;
    document.getElementById('singleAttStatus').value = status;
    document.getElementById('singleMarkForm').submit();
}
function removeAttendance(id, hasCert) {
    const msg = hasCert
        ? 'Delete this attendance record? Its issued certificate for this event will also be deleted.'
        : 'Remove this participant from the event?';
    if (confirm(msg)) {
        document.getElementById('removeAttId').value = id;
        document.getElementById('removeAttForm').submit();
    }
}
</script>
<?php endif; ?>
