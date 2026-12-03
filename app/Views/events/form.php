<?php
use App\Helpers\Security;
use App\Helpers\View;

$isEdit = $event !== null;
$actionUrl = $isEdit ? View::url('events/edit.php?id=' . (int) $event['id']) : View::url('events/create.php');
?>
<div class="glass-card p-4" style="max-width: 760px;">
    <form method="post" action="<?= $actionUrl ?>">
        <?= Security::csrfField() ?>
        <div class="mb-3">
            <label for="event_name" class="form-label fw-semibold">Event Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="event_name" name="event_name" required maxlength="200"
                   value="<?= Security::e($event['event_name'] ?? '') ?>" placeholder="e.g. AI Awareness Programme 2026">
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="start_date" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="start_date" name="start_date" required
                       value="<?= Security::e($event['start_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="col-md-4">
                <label for="end_date" class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="end_date" name="end_date" required
                       value="<?= Security::e($event['end_date'] ?? ($event['start_date'] ?? date('Y-m-d'))) ?>">
            </div>
            <div class="col-md-4">
                <label for="status" class="form-label fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach (['Active', 'Completed', 'Cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($event['status'] ?? 'Active') === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const s = document.getElementById('start_date');
            const e = document.getElementById('end_date');
            if (s && e) {
                const sync = () => {
                    e.min = s.value;
                    if (e.value && e.value < s.value) e.value = s.value;
                };
                s.addEventListener('change', sync);
                sync();
            }
        });
        </script>
        <div class="mb-3">
            <label for="location" class="form-label fw-semibold">Location (Optional)</label>
            <input type="text" class="form-control" id="location" name="location" maxlength="191"
                   value="<?= Security::e($event['location'] ?? '') ?>" placeholder="e.g. KISMEC Training Centre, Kulim">
        </div>
        <div class="mb-4">
            <label for="description" class="form-label fw-semibold">Event Description</label>
            <textarea class="form-control" id="description" name="description" rows="4"
                      placeholder="Brief programme description..."><?= Security::e($event['description'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-kismec">
                <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Update Event' : 'Create Event' ?>
            </button>
            <a href="<?= View::url('events/index.php') ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
