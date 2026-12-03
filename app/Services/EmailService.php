<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\View;
use App\Models\CertificateModel;
use App\Models\SettingModel;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

class EmailService
{
    public function sendCertificateNotification(array $certificate, bool $forceResend = false): array
    {
        $recipient = trim((string) ($certificate['email'] ?? ''));
        $participantId = (int) $certificate['participant_id'];
        $certId = (int) $certificate['id'];

        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->log($participantId, $certId, $recipient ?: 'N/A', 'failed', 'Participant has no valid email address.');
            return ['status' => 'failed', 'message' => 'Participant has no valid email address.'];
        }

        if (!$forceResend) {
            $alreadySent = Database::fetch(
                "SELECT id FROM notification_logs WHERE certificate_id = ? AND notification_type = 'email' AND status = 'sent' LIMIT 1",
                [$certId]
            );
            if ($alreadySent) {
                return ['status' => 'skipped', 'message' => 'Email notification already sent.'];
            }
        }

        $settings = SettingModel::all();
        $configServices = require dirname(__DIR__, 2) . '/config/services.php';
        $mailConf = $configServices['mail'];

        $host = !empty($settings['mail_host']) ? $settings['mail_host'] : $mailConf['host'];
        $port = (int) (!empty($settings['mail_port']) ? $settings['mail_port'] : $mailConf['port']);
        $username = !empty($settings['mail_username']) ? $settings['mail_username'] : $mailConf['username'];
        $password = !empty($settings['mail_password']) ? $settings['mail_password'] : $mailConf['password'];
        $encryption = !empty($settings['mail_encryption']) ? $settings['mail_encryption'] : $mailConf['encryption'];
        $fromAddress = !empty($settings['mail_from_address']) ? $settings['mail_from_address'] : $mailConf['from_address'];
        $fromName = !empty($settings['mail_from_name']) ? $settings['mail_from_name'] : $mailConf['from_name'];

        if (empty($host)) {
            $this->log($participantId, $certId, $recipient, 'failed', 'SMTP host is not configured.');
            return ['status' => 'failed', 'message' => 'SMTP host is not configured.'];
        }

        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $rawToken = CertificateModel::createDownloadToken($certId, (int) ($appConfig['token_ttl_hours'] ?? 168));
        $downloadUrl = View::url('download.php?token=' . urlencode($rawToken));

        $eventDate = Security::formatEventDateRange($certificate['start_date'] ?? '', $certificate['end_date'] ?? null);
        $subject = 'Your KISMEC Certificate Is Ready';

        $htmlBody = $this->buildEmailHtml(
            $certificate['full_name'],
            $certificate['event_name'],
            $eventDate,
            $certificate['certificate_number'],
            $downloadUrl
        );

        $plainBody = "Dear {$certificate['full_name']},\n\n"
            . "Congratulations!\n\n"
            . "Thank you for participating in:\n{$certificate['event_name']}\n"
            . "Event Date: {$eventDate}\n\n"
            . "Your certificate is now available for download.\n"
            . "Retrieve your certificate here:\n{$downloadUrl}\n\n"
            . "Thank you for choosing KISMEC.\n\nBest regards,\nKISMEC Team";

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port ?: 587;
            $mail->SMTPAuth = ($username !== '' || $password !== '');
            $mail->Username = $username;
            $mail->Password = $password;
            if (strtolower($encryption) === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif (strtolower($encryption) === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($recipient, $certificate['full_name']);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $plainBody;

            $mail->send();
            $this->log($participantId, $certId, $recipient, 'sent', 'Email delivered via SMTP.', true);
            return ['status' => 'sent', 'message' => 'Email sent to ' . $recipient];
        } catch (MailException $e) {
            $err = $mail->ErrorInfo ?: $e->getMessage();
            $this->log($participantId, $certId, $recipient, 'failed', $err);
            return ['status' => 'failed', 'message' => $err];
        }
    }

    private function buildEmailHtml(
        string $name,
        string $eventName,
        string $eventDate,
        string $certNumber,
        string $downloadUrl
    ): string {
        $eName = Security::e($name);
        $eEvent = Security::e($eventName);
        $eDate = Security::e($eventDate);
        $eNum = Security::e($certNumber);
        $eUrl = Security::e($downloadUrl);

        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 8px 24px rgba(10,37,64,0.08);">
      <tr>
        <td style="background:#0a2540;padding:24px 32px;color:#ffffff;">
          <h1 style="margin:0;font-size:20px;">KISMEC Digital Certificate Portal</h1>
        </td>
      </tr>
      <tr>
        <td style="padding:32px;line-height:1.6;">
          <p>Dear <strong>{$eName}</strong>,</p>
          <p>Congratulations!</p>
          <p>Thank you for participating in:</p>
          <div style="background:#f8fafc;border-left:4px solid #1d4ed8;padding:14px 18px;margin:16px 0;border-radius:6px;">
            <div style="font-size:16px;font-weight:bold;color:#0a2540;">{$eEvent}</div>
            <div style="font-size:13px;color:#475569;margin-top:4px;">Event Date: {$eDate}</div>
            <div style="font-size:12px;color:#64748b;margin-top:4px;">Certificate Ref: {$eNum}</div>
          </div>
          <p>Your certificate is now available for download. Click the secure button below to retrieve your certificate:</p>
          <p style="text-align:center;margin:28px 0;">
            <a href="{$eUrl}" style="background:#1d4ed8;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:bold;display:inline-block;">
              Download Your Certificate
            </a>
          </p>
          <p style="font-size:12px;color:#64748b;">This secure download link is time-limited and does not expose your personal identification details.</p>
          <p>Thank you for choosing KISMEC.</p>
          <p>Best regards,<br><strong>KISMEC Team</strong></p>
        </td>
      </tr>
    </table>
  </td></tr>
</table>
</body>
</html>
HTML;
    }

    private function log(int $participantId, int $certId, string $recipient, string $status, string $response, bool $sent = false): void
    {
        Database::insert(
            'INSERT INTO notification_logs (participant_id, certificate_id, notification_type, recipient, status, provider_response, sent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $participantId,
                $certId,
                'email',
                $recipient,
                $status,
                $response,
                $sent ? date('Y-m-d H:i:s') : null,
            ]
        );
    }
}
