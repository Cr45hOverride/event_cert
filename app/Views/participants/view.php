<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h2 class="h4 fw-bold mb-1"><?= Security::e($participant['full_name']) ?></h2>
            <div class="text-muted small">
                <strong>IC:</strong> <code><?= Security::e($participant['ic_number']) ?></code>
                &nbsp;&bull;&nbsp;<strong>Phone:</strong> <?= Security::e($participant['phone'] ?: '-') ?>
                &nbsp;&bull;&nbsp;<strong>Email:</strong> <?= Security::e($participant['email'] ?: '-') ?>
                <?php if (!empty($participant['education_status'])): ?>
                    &nbsp;&bull;&nbsp;<strong>Status:</strong> <?= Security::e($participant['education_status']) ?>
                    <?php if (!empty($participant['field_of_study'])): ?>
                        (<?= Security::e($participant['field_of_study']) ?>)
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= View::url('participants/edit.php?id=' . (int) $participant['id']) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit Participant
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <h3 class="h6 fw-bold mb-3">Attended Events (<?= count($events) ?>)</h3>
            <div class="table-responsive">
                <table class="table table-glass table-sm">
                    <thead><tr><th>Event</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($events)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No events attended.</td></tr>
                    <?php else: foreach ($events as $ev): ?>
                        <tr>
                            <td><?= Security::e($ev['event_name']) ?></td>
                            <td><?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?></td>
                            <td><span class="badge bg-<?= $ev['attendance_status'] === 'Present' ? 'success' : 'secondary' ?>"><?= Security::e($ev['attendance_status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <h3 class="h6 fw-bold mb-3">Issued Certificates (<?= count($certificates) ?>)</h3>
            <div class="table-responsive">
                <table class="table table-glass table-sm">
                    <thead><tr><th>Reference</th><th>Event</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php if (empty($certificates)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No certificates issued yet.</td></tr>
                    <?php else: foreach ($certificates as $cert): ?>
                        <tr>
                            <td><code><?= Security::e($cert['certificate_number']) ?></code></td>
                            <td><?= Security::e($cert['event_name']) ?></td>
                            <td>
                                <form method="post" action="<?= View::url('download.php') ?>" class="d-inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="certificate_id" value="<?= (int) $cert['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-pdf"></i> PDF
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
