<?php
use App\Helpers\Security;
use App\Helpers\View;

$isEdit = $editUser !== null;
$actionUrl = $isEdit ? View::url('users/edit.php?id=' . (int) $editUser['id']) : View::url('users/create.php');
$userPerms = $isEdit ? (json_decode((string) ($editUser['permissions'] ?? '[]'), true) ?: []) : array_keys($availablePermissions);
?>
<div class="glass-card p-4" style="max-width: 720px;">
    <form method="post" action="<?= $actionUrl ?>">
        <?= Security::csrfField() ?>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" required value="<?= Security::e($editUser['name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" required value="<?= Security::e($editUser['username'] ?? '') ?>">
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" required value="<?= Security::e($editUser['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Password <?= $isEdit ? '(leave blank to keep current)' : '<span class="text-danger">*</span>' ?></label>
                <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required minlength="8"' ?>>
            </div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Role</label>
                <select name="role" class="form-select">
                    <option value="admin" <?= ($editUser['role'] ?? 'admin') === 'admin' ? 'selected' : '' ?>>Administrator / Staff</option>
                    <option value="super_admin" <?= ($editUser['role'] ?? '') === 'super_admin' ? 'selected' : '' ?>>Super Administrator</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?= ($editUser['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($editUser['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold">Module Permissions (for Staff Admin)</label>
            <div class="row g-2">
                <?php foreach ($availablePermissions as $key => $label): ?>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $key ?>" id="perm_<?= $key ?>"
                               <?= in_array($key, $userPerms, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="perm_<?= $key ?>"><?= Security::e($label) ?></label>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-kismec"><?= $isEdit ? 'Update User' : 'Create User' ?></button>
            <a href="<?= View::url('users/index.php') ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
