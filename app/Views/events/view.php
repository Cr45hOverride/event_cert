<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <span class="badge bg-<?= $event['status'] === 'Active' ? 'primary' : ($event['status'] === 'Completed' ? 'success' : 'secondary') ?> mb-2">
                <?= Security::e($event['status']) ?>
            </span>
            <h2 class="h4 fw-bold mb-1"><?= Security::e($event['event_name']) ?></h2>
            <div class="text-muted small">
                <i class="bi bi-calendar3 me-1"></i><?= Security::e(Security::formatEventDateRange($event['start_date'], $event['end_date'])) ?>
                <?php if (!empty($event['location'])): ?>
                    &nbsp;&bull;&nbsp;<i class="bi bi-geo-alt me-1"></i><?= Security::e($event['location']) ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($event['description'])): ?>
                <p class="mt-3 mb-0"><?= nl2br(Security::e($event['description'])) ?></p>
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= View::url('attendance/index.php?event_id=' . (int) $event['id']) ?>" class="btn btn-kismec btn-sm">
                <i class="bi bi-clipboard-check me-1"></i>Manage Attendance
            </a>
            <a href="<?= View::url('certificates/index.php?event_id=' . (int) $event['id']) ?>" class="btn btn-cyan btn-sm">
                <i class="bi bi-award me-1"></i>Certificates
            </a>
            <a href="<?= View::url('events/edit.php?id=' . (int) $event['id']) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil me-1"></i>Edit
            </a>
        </div>
    </div>
</div>

<div class="glass-card p-4">
    <h3 class="h6 fw-bold mb-3">Registered Participants (<?= count($participants) ?>)</h3>
    <div class="table-responsive">
        <table class="table table-glass align-middle">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Masked IC</th>
                    <th>Email</th>
                    <th>Attendance</th>
                    <th>Certificate</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($participants)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No participants registered for this event yet.</td></tr>
            <?php else: foreach ($participants as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= Security::e($p['full_name']) ?></td>
                    <td><code><?= Security::e(Security::maskIc($p['ic_number_normalized'])) ?></code></td>
                    <td><?= Security::e($p['email'] ?: '-') ?></td>
                    <td><span class="badge bg-<?= $p['attendance_status'] === 'Present' ? 'success' : 'secondary' ?>"><?= Security::e($p['attendance_status']) ?></span></td>
                    <td>
                        <?php if (!empty($p['certificate_number'])): ?>
                            <code><?= Security::e($p['certificate_number']) ?></code>
                        <?php else: ?>
                            <span class="text-muted small">Not issued</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
