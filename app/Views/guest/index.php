<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="mx-auto" style="max-width: 820px;">
    <div class="guest-card p-3 p-sm-4 p-md-5 mb-4">
        <div class="text-center mb-4">
            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2 mb-3">
                <i class="bi bi-patch-check-fill me-1"></i>Official Certificate Verification &amp; Retrieval
            </span>
            <h1 class="h2 fw-bold text-dark mb-2">Welcome to KISMEC Digital Certificate Portal</h1>
            <p class="text-muted mb-0">Retrieve and download your certificates quickly and securely.</p>
        </div>

        <form method="post" action="<?= View::url('cert.php') ?>" class="mx-auto" style="max-width: 520px;">
            <?= Security::csrfField() ?>
            <label for="ic_number" class="form-label fw-semibold">Enter Your Malaysian IC Number</label>
            <div class="d-flex flex-column flex-sm-row gap-2 mb-2">
                <div class="input-group input-group-lg flex-grow-1">
                    <span class="input-group-text bg-white"><i class="bi bi-credit-card-2-front text-primary"></i></span>
                    <input type="text" class="form-control" id="ic_number" name="ic_number" required maxlength="14"
                           inputmode="numeric" placeholder="e.g. 780800-01-1234" autocomplete="off">
                </div>
                <button type="submit" class="btn btn-kismec btn-lg px-4 flex-shrink-0">
                    <i class="bi bi-search me-1"></i>Retrieve
                </button>
            </div>
            <div class="form-text text-center">
                Enter your 12-digit NRIC with or without hyphens. Your IC number is never exposed in URLs.
            </div>
        </form>

        <div class="text-center mt-4 pt-3 border-top border-secondary-subtle">
            <span class="text-muted small me-2">Attending an upcoming programme?</span>
            <a href="<?= View::url('index.php') ?>" class="text-decoration-none fw-semibold small">
                <i class="bi bi-person-plus me-1"></i>Register as a Participant
            </a>
        </div>
    </div>

    <?php if ($searched && $notFoundMessage !== null): ?>
        <div class="glass-panel p-4 text-center border-warning-subtle">
            <div class="fs-2 text-warning mb-2"><i class="bi bi-info-circle"></i></div>
            <p class="mb-0 fw-medium"><?= Security::e($notFoundMessage) ?></p>
        </div>
    <?php elseif ($searched && !empty($certificates)): ?>
        <div class="guest-card p-3 p-sm-4 p-md-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <small class="text-muted text-uppercase fw-bold">Participant</small>
                    <h2 class="h4 fw-bold mb-0"><?= Security::e($participant['full_name']) ?></h2>
                </div>
                <span class="badge bg-success-subtle text-success-emphasis px-3 py-2 rounded-pill">
                    <?= count($certificates) ?> Certificate<?= count($certificates) > 1 ? 's' : '' ?> Found
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-glass align-middle">
                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Event Date</th>
                            <th>Reference No.</th>
                            <th class="text-end">Certificate</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($certificates as $cert): ?>
                        <tr>
                            <td class="fw-semibold"><?= Security::e($cert['event_name']) ?></td>
                            <td><?= Security::e(Security::formatEventDateRange($cert['start_date'], $cert['end_date'])) ?></td>
                            <td><code><?= Security::e($cert['certificate_number']) ?></code></td>
                            <td class="text-end">
                                <form method="post" action="<?= View::url('download.php') ?>" class="d-inline">
                                    <?= Security::csrfField() ?>
                                    <input type="hidden" name="token" value="<?= Security::e($cert['download_token']) ?>">
                                    <button type="submit" class="btn btn-kismec btn-sm">
                                        <i class="bi bi-download me-1"></i>Download PDF
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
