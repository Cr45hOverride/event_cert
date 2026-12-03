<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<?php if (!$waConfigured): ?>
<div class="alert alert-warning glass-panel mb-4">
    <i class="bi bi-whatsapp me-2"></i>
    <strong>WhatsApp Cloud API Status:</strong> WhatsApp delivery is currently <strong>unavailable</strong> (not configured or disabled). The system continues operating normally; configure credentials in System Settings when ready.
</div>
<?php endif; ?>

<div class="glass-card p-3 p-md-4 mb-4">
    <form method="get" action="<?= View::url('certificates/notifications.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Channel</label>
            <select name="type" class="form-select">
                <option value="">All Channels</option>
                <option value="email" <?= $type === 'email' ? 'selected' : '' ?>>Email</option>
                <option value="whatsapp" <?= $type === 'whatsapp' ? 'selected' : '' ?>>WhatsApp</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach (['sent', 'failed', 'unavailable', 'pending'] as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-kismec w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="<?= View::url('certificates/notifications.php') ?>" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="glass-card p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3">Notification Delivery Logs (<?= count($logs) ?>)</h2>
    <div class="table-responsive">
        <table class="table table-glass align-middle">
            <thead>
                <tr>
                    <th>Channel</th>
                    <th>Participant</th>
                    <th>Certificate</th>
                    <th>Recipient</th>
                    <th>Status</th>
                    <th>Response</th>
                    <th>Time</th>
                    <th class="text-end">Retry</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No notification logs recorded yet.</td></tr>
            <?php else: foreach ($logs as $nl): ?>
                <tr>
                    <td><span class="badge bg-light text-dark border"><?= Security::e(strtoupper($nl['notification_type'])) ?></span></td>
                    <td><?= Security::e($nl['full_name']) ?></td>
                    <td><code><?= Security::e($nl['certificate_number']) ?></code></td>
                    <td class="small"><?= Security::e($nl['recipient']) ?></td>
                    <td>
                        <span class="badge bg-<?= $nl['status'] === 'sent' ? 'success' : ($nl['status'] === 'failed' ? 'danger' : 'warning text-dark') ?>">
                            <?= Security::e(ucfirst($nl['status'])) ?>
                        </span>
                    </td>
                    <td class="small text-muted" style="max-width: 240px;"><?= Security::e($nl['provider_response']) ?></td>
                    <td class="small text-nowrap"><?= Security::e(date('d M Y H:i', strtotime($nl['created_at']))) ?></td>
                    <td class="text-end">
                        <?php if ($nl['status'] !== 'sent'): ?>
                        <form method="post" action="<?= View::url('certificates/notifications.php') ?>">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="certificate_id" value="<?= (int) $nl['certificate_id'] ?>">
                            <input type="hidden" name="channel" value="<?= Security::e($nl['notification_type']) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-arrow-repeat"></i> Retry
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
