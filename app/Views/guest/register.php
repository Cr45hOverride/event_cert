<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="mx-auto" style="max-width: 720px;">
    <div class="guest-card p-3 p-sm-4 p-md-5">
        <div class="text-center mb-4">
            <span class="badge rounded-pill bg-info-subtle text-info-emphasis px-3 py-2 mb-3">
                <i class="bi bi-person-plus-fill me-1"></i>Participant Self-Registration
            </span>
            <h1 class="h2 fw-bold text-dark mb-2">Register for a KISMEC Event</h1>
            <p class="text-muted mb-0">
                <?php if ($step === 'check_ic'): ?>
                    Enter your Malaysian IC number to check your profile or register as a new participant.
                <?php elseif ($step === 'existing_select_event'): ?>
                    Your profile was found. Select an event below to complete your registration.
                <?php elseif ($step === 'new_participant'): ?>
                    New participant detected. Please complete your details and select an event.
                <?php else: ?>
                    Registration complete! You may download your certificate below.
                <?php endif; ?>
            </p>
        </div>

        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success glass-panel border-success-subtle mb-4">
                <div class="mb-2"><i class="bi bi-check-circle-fill me-2"></i><?= Security::e($successMessage) ?></div>
                <?php if (!empty($issuedCertificate) && !empty($downloadToken)): ?>
                    <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 pt-2 border-top border-success-subtle">
                        <span class="small text-break">Certificate Ref: <code><?= Security::e($issuedCertificate['certificate_number']) ?></code></span>
                        <form method="post" action="<?= View::url('download.php') ?>" class="d-grid d-sm-inline">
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
        <?php elseif ($step === 'check_ic' || $step === 'done'): ?>
            <form method="post" action="<?= View::url('index.php') ?>" class="mx-auto" style="max-width: 520px;">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="check_ic">
                <label for="ic_number" class="form-label fw-semibold">Malaysian IC Number <span class="text-danger">*</span></label>
                <div class="d-flex flex-column flex-sm-row gap-2 mb-2">
                    <div class="input-group input-group-lg flex-grow-1">
                        <span class="input-group-text bg-white"><i class="bi bi-credit-card-2-front text-primary"></i></span>
                        <input type="text" class="form-control" id="ic_number" name="ic_number" required maxlength="14"
                               inputmode="numeric" pattern="\d{6}-\d{2}-\d{4}" placeholder="e.g. 780800-01-1234" autocomplete="off" autofocus>
                    </div>
                    <button type="submit" class="btn btn-kismec btn-lg px-4 flex-shrink-0">
                        <i class="bi bi-arrow-right-circle me-1"></i>Continue
                    </button>
                </div>
                <div class="form-text text-center">Format: xxxxxx-xx-xxxx</div>
            </form>
        <?php elseif ($step === 'existing_select_event' && $existingParticipant): ?>
            <div class="glass-panel p-3 mb-4 bg-white bg-opacity-75">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2">
                    <div class="min-w-0 text-break">
                        <small class="text-muted text-uppercase fw-bold">Registered Participant</small>
                        <div class="h5 fw-bold mb-1"><?= Security::e($existingParticipant['full_name']) ?></div>
                        <div class="small text-muted d-flex flex-wrap column-gap-3 row-gap-1">
                            <span><strong>IC:</strong> <code><?= Security::e($existingParticipant['ic_number']) ?></code></span>
                            <?php if (!empty($existingParticipant['phone'])): ?>
                                <span><strong>Phone:</strong> <?= Security::e($existingParticipant['phone']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($existingParticipant['email'])): ?>
                                <span class="text-break"><strong>Email:</strong> <?= Security::e($existingParticipant['email']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($existingParticipant['education_status'])): ?>
                                <span class="w-100">
                                    <strong>Status:</strong> <?= Security::e($existingParticipant['education_status']) ?>
                                    <?php if (!empty($existingParticipant['field_of_study'])): ?>
                                        (<?= Security::e($existingParticipant['field_of_study']) ?>)
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="<?= View::url('index.php') ?>" class="btn btn-sm btn-outline-secondary flex-shrink-0">Change IC</a>
                </div>
            </div>

            <form method="post" action="<?= View::url('index.php') ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="register_existing">
                <?php if (empty($existingParticipant['education_status'])): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="education_status" class="form-label fw-semibold">Status Pendidikan <span class="text-danger">*</span></label>
                            <select class="form-select" id="education_status" name="education_status" required>
                                <option value="">-- Pilih Status --</option>
                                <?php foreach (\App\Models\ParticipantModel::EDUCATION_STATUSES as $st): ?>
                                    <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="fieldOfStudyWrap">
                            <label for="field_of_study" class="form-label fw-semibold">Bidang Pengajian <span class="text-danger">*</span></label>
                            <select class="form-select" id="field_of_study" name="field_of_study">
                                <option value="">-- Pilih Bidang --</option>
                                <?php foreach (\App\Models\ParticipantModel::FIELDS_OF_STUDY as $fld): ?>
                                    <option value="<?= Security::e($fld) ?>"><?= Security::e($fld) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="mb-4">
                    <label for="event_id" class="form-label fw-semibold">Select Event <span class="text-danger">*</span></label>
                    <select class="form-select" id="event_id" name="event_id" required>
                        <option value="">-- Choose an Active Event --</option>
                        <?php foreach ($activeEvents as $ev): ?>
                            <?php $already = in_array((int) $ev['id'], $registeredEventIds, true); ?>
                            <option value="<?= (int) $ev['id'] ?>" <?= $already ? 'disabled' : '' ?>>
                                <?= Security::e($ev['event_name']) ?> (<?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?>)<?= $already ? ' — [Already Registered]' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-kismec w-100 py-2">
                    <i class="bi bi-check-circle me-2"></i>Register &amp; Get Certificate
                </button>
            </form>
        <?php elseif ($step === 'new_participant'): ?>
            <form method="post" action="<?= View::url('index.php') ?>">
                <?= Security::csrfField() ?>
                <input type="hidden" name="action" value="register_new">

                <div class="mb-3">
                    <label for="event_id" class="form-label fw-semibold">Select Event <span class="text-danger">*</span></label>
                    <select class="form-select" id="event_id" name="event_id" required>
                        <option value="">-- Choose an Active Event --</option>
                        <?php foreach ($activeEvents as $ev): ?>
                            <option value="<?= (int) $ev['id'] ?>">
                                <?= Security::e($ev['event_name']) ?> (<?= Security::e(Security::formatEventDateRange($ev['start_date'], $ev['end_date'], 'd M Y')) ?><?= !empty($ev['location']) ? ' - ' . Security::e($ev['location']) : '' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="full_name" class="form-label fw-semibold">Full Name (as printed on certificate) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="160"
                           placeholder="e.g. Ahmad bin Ali" autofocus>
                </div>

                <div class="mb-3">
                    <label for="ic_number" class="form-label fw-semibold">Malaysian IC Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="ic_number" name="ic_number" required maxlength="14"
                           pattern="\d{6}-\d{2}-\d{4}" value="<?= Security::e($checkedIc) ?>" readonly>
                    <div class="form-text">
                        Format: xxxxxx-xx-xxxx &bull; <a href="<?= View::url('index.php') ?>">Use a different IC</a>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="phone" class="form-label fw-semibold">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" maxlength="13"
                               inputmode="numeric" pattern="0\d{1,2}-\d{7,8}" placeholder="e.g. 019-4090980">
                        <div class="form-text">Include hyphen, e.g. 019-4090980</div>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="191"
                               placeholder="e.g. ahmad@example.com">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="education_status" class="form-label fw-semibold">Status Pendidikan <span class="text-danger">*</span></label>
                        <select class="form-select" id="education_status" name="education_status" required>
                            <option value="">-- Pilih Status --</option>
                            <?php foreach (\App\Models\ParticipantModel::EDUCATION_STATUSES as $st): ?>
                                <option value="<?= Security::e($st) ?>"><?= Security::e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 d-none" id="fieldOfStudyWrap">
                        <label for="field_of_study" class="form-label fw-semibold">Bidang Pengajian <span class="text-danger">*</span></label>
                        <select class="form-select" id="field_of_study" name="field_of_study">
                            <option value="">-- Pilih Bidang --</option>
                            <?php foreach (\App\Models\ParticipantModel::FIELDS_OF_STUDY as $fld): ?>
                                <option value="<?= Security::e($fld) ?>"><?= Security::e($fld) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-kismec w-100 py-2">
                    <i class="bi bi-check-circle me-2"></i>Submit Registration &amp; Get Certificate
                </button>
            </form>
        <?php endif; ?>

        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const statusEl = document.getElementById('education_status');
            const wrapEl = document.getElementById('fieldOfStudyWrap');
            const fieldEl = document.getElementById('field_of_study');
            const needField = <?= json_encode(\App\Models\ParticipantModel::FIELD_REQUIRED_STATUSES) ?>;
            if (statusEl && wrapEl && fieldEl) {
                const toggleField = () => {
                    const show = needField.includes(statusEl.value);
                    wrapEl.classList.toggle('d-none', !show);
                    fieldEl.required = show;
                    if (!show) fieldEl.value = '';
                };
                statusEl.addEventListener('change', toggleField);
                toggleField();
            }
        });
        </script>

        <div class="text-center mt-4 pt-3 border-top border-secondary-subtle">
            <a href="<?= View::url('cert.php') ?>" class="text-decoration-none fw-semibold">
                <i class="bi bi-award me-1"></i>Already registered? Retrieve your certificates here
            </a>
        </div>
    </div>
</div>
