<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">System Users (<?= count($users) ?>)</h2>
        <a href="<?= View::url('users/create.php') ?>" class="btn btn-kismec btn-sm">
            <i class="bi bi-person-plus me-1"></i>Add User
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-glass align-middle">
            <thead>
                <tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-semibold"><?= Security::e($u['name']) ?></td>
                    <td><code><?= Security::e($u['username']) ?></code></td>
                    <td><?= Security::e($u['email']) ?></td>
                    <td><span class="badge bg-<?= $u['role'] === 'super_admin' ? 'dark' : 'primary' ?>"><?= $u['role'] === 'super_admin' ? 'Super Admin' : 'Staff Admin' ?></span></td>
                    <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>"><?= Security::e(ucfirst($u['status'])) ?></span></td>
                    <td class="small"><?= Security::e($u['last_login_at'] ?: 'Never') ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= View::url('users/edit.php?id=' . (int) $u['id']) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="<?= View::url('users/delete.php') ?>" class="d-inline" data-confirm="Delete this user?">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
