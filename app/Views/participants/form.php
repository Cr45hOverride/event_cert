<?php
use App\Helpers\Security;
use App\Helpers\View;

$isEdit = $participant !== null;
$actionUrl = $isEdit ? View::url('participants/edit.php?id=' . (int) $participant['id']) : View::url('participants/create.php');
?>
<div class="glass-card p-4" style="max-width: 700px;">
    <form method="post" action="<?= $actionUrl ?>">
        <?= Security::csrfField() ?>
        <div class="mb-3">
            <label for="full_name" class="form-label fw-semibold">Full Name (as printed on certificate) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="160"
                   value="<?= Security::e($participant['full_name'] ?? '') ?>" placeholder="e.g. Ahmad bin Ali">
        </div>
        <div class="mb-3">
            <label for="ic_number" class="form-label fw-semibold">Malaysian IC Number <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="ic_number" name="ic_number" required maxlength="14"
                   pattern="\d{6}-\d{2}-\d{4}" value="<?= Security::e($participant['ic_number'] ?? '') ?>" placeholder="e.g. 740911-08-5839">
            <div class="form-text">Format: xxxxxx-xx-xxxx</div>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label for="phone" class="form-label fw-semibold">Phone Number</label>
                <input type="text" class="form-control" id="phone" name="phone" maxlength="13"
                       pattern="0\d{1,2}-\d{7,8}" value="<?= Security::e($participant['phone'] ?? '') ?>" placeholder="e.g. 019-4090980">
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label fw-semibold">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" maxlength="191"
                       value="<?= Security::e($participant['email'] ?? '') ?>" placeholder="e.g. ahmad@example.com">
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-kismec">
                <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update Participant' : 'Register Participant' ?>
            </button>
            <a href="<?= View::url('participants/index.php') ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
