<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <form method="get" action="<?= View::url('events/index.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" class="form-control" value="<?= Security::e($filters['search']) ?>" placeholder="Event name, location...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach (['Active', 'Completed', 'Cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">From Date</label>
            <input type="date" name="date_from" class="form-control" value="<?= Security::e($filters['date_from']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">To Date</label>
            <input type="date" name="date_to" class="form-control" value="<?= Security::e($filters['date_to']) ?>">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-kismec w-100"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="<?= View::url('events/index.php') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="glass-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">All Events (<?= count($events) ?>)</h2>
        <a href="<?= View::url('events/create.php') ?>" class="btn btn-kismec btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Create Event
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-glass align-middle">
            <thead>
                <tr>
                    <th>Event Name</th>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Present</th>
                    <th>Certificates</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($events)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No events found.</td></tr>
            <?php else: foreach ($events as $ev): ?>
                <tr>
                    <td>
                        <a href="<?= View::url('events/view.php?id=' . (int) $ev['id']) ?>" class="fw-semibold text-decoration-none">
                            <?= Security::e($ev['event_name']) ?>
                        </a>
                    </td>
                    <td><?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?></td>
                    <td><?= Security::e($ev['location'] ?: '-') ?></td>
                    <td>
                        <span class="badge bg-<?= $ev['status'] === 'Active' ? 'primary' : ($ev['status'] === 'Completed' ? 'success' : 'secondary') ?>">
                            <?= Security::e($ev['status']) ?>
                        </span>
                    </td>
                    <td><?= (int) $ev['registered_count'] ?></td>
                    <td><?= (int) $ev['present_count'] ?></td>
                    <td><span class="badge bg-info text-dark"><?= (int) $ev['certificate_count'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= View::url('attendance/index.php?event_id=' . (int) $ev['id']) ?>" class="btn btn-sm btn-outline-success" title="Attendance">
                            <i class="bi bi-clipboard-check"></i>
                        </a>
                        <a href="<?= View::url('events/view.php?id=' . (int) $ev['id']) ?>" class="btn btn-sm btn-outline-primary" title="View">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= View::url('events/edit.php?id=' . (int) $ev['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="post" action="<?= View::url('events/delete.php') ?>" class="d-inline" data-confirm="Delete this event? This cannot be undone.">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete" <?= (int) $ev['certificate_count'] > 0 ? 'disabled' : '' ?>>
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
