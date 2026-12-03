<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-3 p-md-4 mb-4">
    <form method="get" action="<?= View::url('logs/index.php') ?>" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Module</label>
            <select name="module" class="form-select">
                <option value="">All Modules</option>
                <?php foreach (['auth', 'events', 'participants', 'attendance', 'certificates', 'notifications', 'users', 'settings'] as $m): ?>
                    <option value="<?= $m ?>" <?= $filters['module'] === $m ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" class="form-control" value="<?= Security::e($filters['search']) ?>" placeholder="Details, username, IP...">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-kismec w-100">Filter</button>
            <a href="<?= View::url('logs/index.php') ?>" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

<div class="glass-card p-3 p-md-4">
    <h2 class="h6 fw-bold mb-3">Recent Audit Trail (<?= count($logs) ?>)</h2>
    <div class="table-responsive">
        <table class="table table-glass table-sm align-middle">
            <thead>
                <tr><th>Timestamp</th><th>User</th><th>Module</th><th>Action</th><th>Details</th><th>IP Address</th></tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No audit logs found.</td></tr>
            <?php else: foreach ($logs as $log): ?>
                <tr>
                    <td class="small text-nowrap"><?= Security::e($log['created_at']) ?></td>
                    <td><?= Security::e($log['username'] ?: 'Guest / System') ?></td>
                    <td><span class="badge bg-light text-dark border"><?= Security::e($log['module']) ?></span></td>
                    <td><code><?= Security::e($log['action']) ?></code></td>
                    <td class="small"><?= Security::e($log['details']) ?></td>
                    <td class="small"><code><?= Security::e($log['ip_address']) ?></code></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
