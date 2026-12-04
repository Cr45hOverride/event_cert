<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <form method="get" action="<?= View::url('participants/index.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-9">
            <label class="form-label small fw-semibold">Search Participants</label>
            <input type="text" name="search" class="form-control" value="<?= Security::e($search) ?>"
                   placeholder="Search by full name, IC number (with or without hyphens), email, or phone...">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-kismec w-100"><i class="bi bi-search me-1"></i>Search</button>
            <a href="<?= View::url('participants/index.php') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="glass-card p-3 p-md-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Participants Directory (<?= count($participants) ?>)</h2>
        <a href="<?= View::url('participants/create.php') ?>" class="btn btn-kismec btn-sm">
            <i class="bi bi-person-plus me-1"></i>Register Participant
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-glass align-middle">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>IC Number (Masked)</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Status Pendidikan</th>
                    <th>Events</th>
                    <th>Certificates</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($participants)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No participants found.</td></tr>
            <?php else: foreach ($participants as $p): ?>
                <tr>
                    <td>
                        <a href="<?= View::url('participants/view.php?id=' . (int) $p['id']) ?>" class="fw-semibold text-decoration-none">
                            <?= Security::e($p['full_name']) ?>
                        </a>
                    </td>
                    <td><code><?= Security::e(Security::maskIc($p['ic_number_normalized'])) ?></code></td>
                    <td><?= Security::e($p['phone'] ?: '-') ?></td>
                    <td><?= Security::e($p['email'] ?: '-') ?></td>
                    <td class="small">
                        <?php if (!empty($p['education_status'])): ?>
                            <div><?= Security::e($p['education_status']) ?></div>
                            <?php if (!empty($p['field_of_study'])): ?>
                                <span class="badge bg-info-subtle text-info-emphasis"><?= Security::e($p['field_of_study']) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-primary-subtle text-primary-emphasis"><?= (int) $p['events_count'] ?></span></td>
                    <td><span class="badge bg-info text-dark"><?= (int) $p['certificates_count'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= View::url('participants/view.php?id=' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-primary" title="View Profile">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= View::url('participants/edit.php?id=' . (int) $p['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="post" action="<?= View::url('participants/delete.php') ?>" class="d-inline" data-confirm="Delete this participant?">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete" <?= ((int) $p['events_count'] > 0 || (int) $p['certificates_count'] > 0) ? 'disabled' : '' ?>>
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
