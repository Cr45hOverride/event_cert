<?php
use App\Helpers\Security;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <form method="get" action="<?= View::url('certificates/index.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Filter by Event</label>
            <select name="event_id" class="form-select" onchange="this.form.submit()">
                <option value="">All Events</option>
                <?php foreach ($events as $ev): ?>
                    <option value="<?= (int) $ev['id'] ?>" <?= $eventId === (int) $ev['id'] ? 'selected' : '' ?>>
                        <?= Security::e($ev['event_name']) ?> (<?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" class="form-control" value="<?= Security::e($search) ?>" placeholder="Certificate ref, participant, event...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-kismec w-100"><i class="bi bi-search me-1"></i>Filter</button>
            <a href="<?= View::url('certificates/index.php') ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>

    <?php if ($eventId > 0): ?>
    <hr class="my-3 opacity-25">
    <form method="post" action="<?= View::url('certificates/index.php') ?>" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <?= Security::csrfField() ?>
        <input type="hidden" name="action" value="generate_event">
        <input type="hidden" name="event_id" value="<?= $eventId ?>">
        <div>
            <span class="fw-semibold">Eligible Present Participants without Certificates:</span>
            <span class="badge bg-primary ms-1"><?= $eligibleCount ?></span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="send_notifications" value="1" id="sendNotifs" checked>
                <label class="form-check-label small" for="sendNotifs">Send Email &amp; WhatsApp notifications</label>
            </div>
            <button type="submit" class="btn btn-success btn-sm" <?= $eligibleCount === 0 ? 'disabled' : '' ?>>
                <i class="bi bi-award-fill me-1"></i>Generate All Eligible Certificates
            </button>
        </div>
    </form>
    <?php endif; ?>
</div>

<div class="glass-card p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3">Issued Certificates (<?= count($certificates) ?>)</h2>
    <div class="table-responsive">
        <table class="table table-glass align-middle">
            <thead>
                <tr>
                    <th>Certificate Ref</th>
                    <th>Participant</th>
                    <th>Event</th>
                    <th>Generated At</th>
                    <th>Ver.</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($certificates)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No certificates issued yet. Select an event above or mark participants Present in Attendance first.</td></tr>
            <?php else: foreach ($certificates as $c): ?>
                <tr>
                    <td><code><?= Security::e($c['certificate_number']) ?></code></td>
                    <td>
                        <div class="fw-semibold"><?= Security::e($c['full_name']) ?></div>
                        <small class="text-muted"><?= Security::e(Security::maskIc($c['ic_number_normalized'])) ?></small>
                    </td>
                    <td>
                        <div><?= Security::e($c['event_name']) ?></div>
                        <small class="text-muted"><?= Security::e(Security::formatEventDateRange($c['start_date'], $c['end_date'], 'd M Y')) ?></small>
                    </td>
                    <td class="small"><?= Security::e(date('d M Y H:i', strtotime($c['generated_at']))) ?></td>
                    <td><span class="badge bg-light text-dark border">v<?= (int) $c['template_version'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <form method="post" action="<?= View::url('download.php') ?>" class="d-inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="certificate_id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Download PDF">
                                <i class="bi bi-file-earmark-pdf"></i> PDF
                            </button>
                        </form>
                        <form method="post" action="<?= View::url('certificates/index.php') ?>" class="d-inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="regenerate">
                            <input type="hidden" name="event_id" value="<?= $eventId ?>">
                            <input type="hidden" name="certificate_id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Regenerate PDF with current template">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </form>
                        <?php if (AuthMiddleware::hasPermission('notifications')): ?>
                        <form method="post" action="<?= View::url('certificates/index.php') ?>" class="d-inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="resend_email">
                            <input type="hidden" name="event_id" value="<?= $eventId ?>">
                            <input type="hidden" name="certificate_id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-info" title="Send / Resend Email">
                                <i class="bi bi-envelope"></i>
                            </button>
                        </form>
                        <form method="post" action="<?= View::url('certificates/index.php') ?>" class="d-inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="action" value="resend_whatsapp">
                            <input type="hidden" name="event_id" value="<?= $eventId ?>">
                            <input type="hidden" name="certificate_id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Send / Resend WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
