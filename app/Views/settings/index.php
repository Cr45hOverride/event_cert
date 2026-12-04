<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<form method="post" action="<?= View::url('settings/index.php') ?>">
    <?= Security::csrfField() ?>

    <div class="row g-4">
        <!-- Certificate & Template Settings -->
        <div class="col-lg-6">
            <div class="glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-award me-2 text-primary"></i>Certificate Template &amp; Numbering</h2>
                    <a href="<?= View::url('settings/designer.php') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-aspect-ratio me-1"></i>Open Visual Designer
                    </a>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Reference Prefix</label>
                        <input type="text" name="cert_prefix" class="form-control" value="<?= Security::e($settings['cert_prefix'] ?? 'KISMEC') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reference Year</label>
                        <input type="text" name="cert_year" class="form-control" value="<?= Security::e($settings['cert_year'] ?? date('Y')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Seq Digits</label>
                        <input type="number" name="cert_sequence_pad" class="form-control" min="4" max="10" value="<?= Security::e($settings['cert_sequence_pad'] ?? '6') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Certificate Heading</label>
                    <input type="text" name="cert_heading" class="form-control" value="<?= Security::e($settings['cert_heading'] ?? 'CERTIFICATE OF PARTICIPATION') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Subheading</label>
                    <input type="text" name="cert_subheading" class="form-control" value="<?= Security::e($settings['cert_subheading'] ?? 'This is to proudly certify that') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Body Text</label>
                    <input type="text" name="cert_body_text" class="form-control" value="<?= Security::e($settings['cert_body_text'] ?? 'has successfully participated in the programme') ?>">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Authorized Signatory Name</label>
                        <input type="text" name="cert_signatory_name" class="form-control" value="<?= Security::e($settings['cert_signatory_name'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Signatory Designation</label>
                        <input type="text" name="cert_signatory_title" class="form-control" value="<?= Security::e($settings['cert_signatory_title'] ?? '') ?>">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Primary Border Color</label>
                        <input type="color" name="cert_border_color" class="form-control form-control-color w-100" value="<?= Security::e($settings['cert_border_color'] ?? '#0a2540') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Accent Color</label>
                        <input type="color" name="cert_accent_color" class="form-control form-control-color w-100" value="<?= Security::e($settings['cert_accent_color'] ?? '#1d4ed8') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- SMTP & WhatsApp Settings -->
        <div class="col-lg-6">
            <div class="glass-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-envelope-at me-2 text-info"></i>SMTP Email Configuration</h2>
                <div class="row g-2 mb-2">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">SMTP Host</label>
                        <input type="text" name="mail_host" class="form-control" value="<?= Security::e($settings['mail_host'] ?? '') ?>" placeholder="smtp.gmail.com">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Port</label>
                        <input type="number" name="mail_port" class="form-control" value="<?= Security::e($settings['mail_port'] ?? '587') ?>">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SMTP Username</label>
                        <input type="text" name="mail_username" class="form-control" value="<?= Security::e($settings['mail_username'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SMTP Password (leave blank to keep)</label>
                        <input type="password" name="mail_password" class="form-control" placeholder="••••••••">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Encryption</label>
                        <select name="mail_encryption" class="form-select">
                            <option value="tls" <?= ($settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS</option>
                            <option value="ssl" <?= ($settings['mail_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                            <option value="" <?= ($settings['mail_encryption'] ?? '') === '' ? 'selected' : '' ?>>None</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Sender Email</label>
                        <input type="email" name="mail_from_address" class="form-control" value="<?= Security::e($settings['mail_from_address'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Sender Name</label>
                        <input type="text" name="mail_from_name" class="form-control" value="<?= Security::e($settings['mail_from_name'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-whatsapp me-2 text-success"></i>WhatsApp Business Cloud API</h2>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="whatsapp_enabled" value="1" id="waEnabled"
                               <?= ($settings['whatsapp_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="waEnabled">Enabled</label>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">API Base URL</label>
                    <input type="text" name="whatsapp_api_url" class="form-control" value="<?= Security::e($settings['whatsapp_api_url'] ?? 'https://graph.facebook.com/v20.0') ?>">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone Number ID</label>
                        <input type="text" name="whatsapp_phone_number_id" class="form-control" value="<?= Security::e($settings['whatsapp_phone_number_id'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Access Token (leave blank to keep)</label>
                        <input type="password" name="whatsapp_access_token" class="form-control" placeholder="••••••••">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Approved Template Name</label>
                        <input type="text" name="whatsapp_template_name" class="form-control" value="<?= Security::e($settings['whatsapp_template_name'] ?? 'kismec_certificate_ready') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Language Code</label>
                        <input type="text" name="whatsapp_template_lang" class="form-control" value="<?= Security::e($settings['whatsapp_template_lang'] ?? 'en') ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- PDPA Notice -->
        <div class="col-12">
            <div class="glass-card p-4">
                <label class="form-label fw-semibold"><i class="bi bi-shield-check me-2 text-primary"></i>PDPA Privacy Notice (Displayed on Public Portal)</label>
                <textarea name="pdpa_notice" class="form-control" rows="2"><?= Security::e($settings['pdpa_notice'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-kismec px-4">
            <i class="bi bi-save me-1"></i>Save All Settings
        </button>
    </div>
</form>
