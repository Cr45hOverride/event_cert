<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="mx-auto" style="max-width: 720px;">
    <div class="guest-card p-4 p-md-5">
        <div class="text-center mb-4">
            <span class="badge rounded-pill bg-info-subtle text-info-emphasis px-3 py-2 mb-3">
                <i class="bi bi-person-plus-fill me-1"></i>Participant Self-Registration
            </span>
            <h1 class="h2 fw-bold text-dark mb-2">Register for a KISMEC Event</h1>
            <p class="text-muted mb-0">Select an active event and enter your participant information below.</p>
        </div>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success glass-panel border-success-subtle mb-4">
                <div class="mb-2"><i class="bi bi-check-circle-fill me-2"></i><?= Security::e($successMessage) ?></div>
                <?php if (!empty($issuedCertificate) && !empty($downloadToken)): ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top border-success-subtle">
                        <span class="small">Certificate Ref: <code><?= Security::e($issuedCertificate['certificate_number']) ?></code></span>
                        <form method="post" action="<?= View::url('download.php') ?>" class="d-inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="token" value="<?= Security::e($downloadToken) ?>">
                            <button type="submit" class="btn btn-kismec btn-sm">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Download Certificate PDF
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($activeEvents)): ?>
            <div class="alert alert-warning glass-panel text-center mb-0">
                <i class="bi bi-calendar-x me-2"></i>There are currently no active events open for registration.
            </div>
        <?php else: ?>
            <form method="post" action="<?= View::url('index.php') ?>">
                <?= Security::csrfField() ?>

                <div class="mb-3">
                    <label for="event_id" class="form-label fw-semibold">Select Event <span class="text-danger">*</span></label>
                    <select class="form-select" id="event_id" name="event_id" required>
                        <option value="">-- Choose an Active Event --</option>
                        <?php foreach ($activeEvents as $ev): ?>
                            <option value="<?= (int) $ev['id'] ?>">
                                <?= Security::e($ev['event_name']) ?> (<?= Security::e(date('d M Y', strtotime($ev['event_date']))) ?><?= !empty($ev['location']) ? ' - ' . Security::e($ev['location']) : '' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="full_name" class="form-label fw-semibold">Full Name (as printed on certificate) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="160"
                           placeholder="e.g. Ahmad bin Ali">
                </div>

                <div class="mb-3">
                    <label for="ic_number" class="form-label fw-semibold">Malaysian IC Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ic_number" name="ic_number" required maxlength="14"
                           pattern="\d{6}-\d{2}-\d{4}" placeholder="e.g. 740911-08-5839" autocomplete="off">
                    <div class="form-text">Format: xxxxxx-xx-xxxx</div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" maxlength="13"
                               pattern="0\d{1,2}-\d{7,8}" placeholder="e.g. 019-4090980">
                        <div class="form-text">Include hyphen, e.g. 019-4090980</div>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="191"
                               placeholder="e.g. ahmad@example.com">
                    </div>
                </div>

                <button type="submit" class="btn btn-kismec w-100 py-2">
                    <i class="bi bi-check-circle me-2"></i>Submit Registration
                </button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-4 pt-3 border-top border-secondary-subtle">
            <a href="<?= View::url('cert.php') ?>" class="text-decoration-none fw-semibold">
                <i class="bi bi-award me-1"></i>Already registered? Retrieve your certificates here
            </a>
        </div>
    </div>
</div>
