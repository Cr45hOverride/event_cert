<?php
use App\Helpers\Security;
?>
<div class="mx-auto" style="max-width: 720px;">
    <?php if ($ref === ''): ?>
        <div class="guest-card p-4 p-md-5 text-center">
            <div class="mb-3 text-primary" style="font-size: 2.5rem;"><i class="bi bi-qr-code-scan"></i></div>
            <h1 class="h3 fw-bold text-dark mb-2">KISMEC Certificate Verification</h1>
            <p class="text-muted mb-0">Please scan the QR code printed on a KISMEC certificate to verify its authenticity.</p>
        </div>
    <?php elseif (!$certificate): ?>
        <div class="glass-panel p-4 p-md-5 text-center border-danger-subtle">
            <div class="fs-1 text-danger mb-2"><i class="bi bi-x-octagon"></i></div>
            <h1 class="h4 fw-bold text-danger mb-2">Invalid or Revoked Certificate</h1>
            <p class="text-muted mb-0">This verification link is invalid or the certificate has been revoked.</p>
        </div>
    <?php else: ?>
        <div class="guest-card p-4 p-md-5 border-success-subtle">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="stat-icon emerald"><i class="bi bi-patch-check-fill"></i></div>
                <div>
                    <span class="badge bg-success-subtle text-success-emphasis mb-1">Verified Authentic</span>
                    <h1 class="h4 fw-bold mb-0"><?= Security::e($certificate['certificate_number']) ?></h1>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-glass mb-0">
                    <tbody>
                        <tr>
                            <th style="width: 35%;">Participant Name</th>
                            <td class="fw-bold"><?= Security::e($certificate['full_name']) ?></td>
                        </tr>
                        <tr>
                            <th>IC Number (Masked)</th>
                            <td><code><?= Security::e(Security::maskIcStrict($certificate['ic_number_normalized'])) ?></code></td>
                        </tr>
                        <tr>
                            <th>Programme / Event</th>
                            <td class="fw-semibold text-primary"><?= Security::e($certificate['event_name']) ?></td>
                        </tr>
                        <tr>
                            <th>Event Date</th>
                            <td><?= Security::e(Security::formatEventDateRange($certificate['start_date'], $certificate['end_date'])) ?></td>
                        </tr>
                        <?php if (!empty($certificate['location'])): ?>
                        <tr>
                            <th>Location</th>
                            <td><?= Security::e($certificate['location']) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Issued Date</th>
                            <td><?= Security::e(date('d F Y', strtotime($certificate['generated_at']))) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
