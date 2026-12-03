<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Models\AuditLogModel;
use App\Models\CertificateModel;
use App\Models\SettingModel;
use RuntimeException;

class CertificateService
{
    private PdfService $pdfService;
    private EmailService $emailService;
    private WhatsAppService $whatsAppService;

    public function __construct()
    {
        $this->pdfService = new PdfService();
        $this->emailService = new EmailService();
        $this->whatsAppService = new WhatsAppService();
    }

    public function issueForParticipant(int $eventId, int $participantId, ?int $adminUserId = null, bool $sendNotifications = true): array
    {
        $att = Database::fetch(
            'SELECT * FROM attendance WHERE event_id = ? AND participant_id = ? LIMIT 1',
            [$eventId, $participantId]
        );
        if (!$att || $att['attendance_status'] !== 'Present') {
            throw new RuntimeException('Only participants marked as PRESENT are eligible for certificate generation.');
        }

        $existing = CertificateModel::findByParticipantAndEvent($participantId, $eventId);
        if ($existing) {
            return CertificateModel::find((int) $existing['id']);
        }

        $settings = SettingModel::all();
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($settings['cert_prefix'] ?? 'KISMEC')) ?: 'KISMEC';
        $year = preg_replace('/[^0-9]/', '', $settings['cert_year'] ?? date('Y')) ?: date('Y');
        $pad = max(4, min(10, (int) ($settings['cert_sequence_pad'] ?? 6)));
        $tplVersion = max(1, (int) ($settings['cert_template_version'] ?? 1));

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $certNumber = CertificateModel::nextCertificateNumber($prefix, $year, $pad);
            $safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '_', $certNumber) . '.pdf';

            $certId = Database::insert(
                "INSERT INTO certificates (certificate_number, participant_id, event_id, generated_at, generated_by, pdf_path, template_version, status)
                 VALUES (?, ?, ?, NOW(), ?, ?, ?, 'active')",
                [$certNumber, $participantId, $eventId, $adminUserId, $safeFilename, $tplVersion]
            );
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $cert = CertificateModel::find($certId);
        $this->pdfService->generateCertificatePdf($cert, true);

        AuditLogModel::record(
            $adminUserId,
            'GENERATE',
            'certificates',
            $certId,
            "Generated certificate {$cert['certificate_number']} for participant #{$participantId}, event #{$eventId}"
        );

        if ($sendNotifications) {
            try {
                $this->emailService->sendCertificateNotification($cert);
            } catch (\Throwable $e) {
                error_log('Certificate email notification error: ' . $e->getMessage());
            }
            try {
                $this->whatsAppService->sendCertificateNotification($cert);
            } catch (\Throwable $e) {
                error_log('Certificate WhatsApp notification error: ' . $e->getMessage());
            }
        }

        return $cert;
    }

    public function issueAllForEvent(int $eventId, ?int $adminUserId = null, bool $sendNotifications = true): array
    {
        $eligible = Database::fetchAll(
            "SELECT a.participant_id
             FROM attendance a
             LEFT JOIN certificates c ON c.event_id = a.event_id AND c.participant_id = a.participant_id
             WHERE a.event_id = ? AND a.attendance_status = 'Present' AND c.id IS NULL",
            [$eventId]
        );

        $issued = 0;
        $errors = 0;
        foreach ($eligible as $row) {
            try {
                $this->issueForParticipant($eventId, (int) $row['participant_id'], $adminUserId, $sendNotifications);
                $issued++;
            } catch (\Throwable $e) {
                $errors++;
                error_log('Batch certificate generation error: ' . $e->getMessage());
            }
        }

        return ['issued' => $issued, 'errors' => $errors];
    }

    public function regenerate(int $certificateId, ?int $adminUserId = null): array
    {
        $cert = CertificateModel::find($certificateId);
        if (!$cert) {
            throw new RuntimeException('Certificate not found.');
        }

        $newVersion = ((int) $cert['template_version']) + 1;
        Database::execute(
            'UPDATE certificates SET template_version = ?, generated_at = NOW(), generated_by = ? WHERE id = ?',
            [$newVersion, $adminUserId, $certificateId]
        );

        $updated = CertificateModel::find($certificateId);
        $this->pdfService->generateCertificatePdf($updated, true);

        AuditLogModel::record(
            $adminUserId,
            'REGENERATE',
            'certificates',
            $certificateId,
            "Regenerated certificate {$updated['certificate_number']} (v{$newVersion})"
        );

        return $updated;
    }
}
