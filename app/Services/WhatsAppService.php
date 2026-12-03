<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\Security;
use App\Helpers\View;
use App\Models\CertificateModel;
use App\Models\SettingModel;

class WhatsAppService
{
    public function isConfigured(): bool
    {
        $settings = SettingModel::all();
        $conf = (require dirname(__DIR__, 2) . '/config/services.php')['whatsapp'];

        $enabled = ($settings['whatsapp_enabled'] ?? '0') === '1';
        $token = !empty($settings['whatsapp_access_token']) ? $settings['whatsapp_access_token'] : $conf['access_token'];
        $phoneId = !empty($settings['whatsapp_phone_number_id']) ? $settings['whatsapp_phone_number_id'] : $conf['phone_number_id'];

        return $enabled && $token !== '' && $phoneId !== '';
    }

    public function sendCertificateNotification(array $certificate, bool $forceResend = false): array
    {
        $participantId = (int) $certificate['participant_id'];
        $certId = (int) $certificate['id'];
        $phone = Security::normalizePhone($certificate['phone'] ?? '');

        if (!$this->isConfigured()) {
            $this->log($participantId, $certId, $phone ?: 'N/A', 'unavailable', 'WhatsApp Business Cloud API is not configured or disabled.');
            return ['status' => 'unavailable', 'message' => 'WhatsApp delivery is unavailable (not configured).'];
        }

        if ($phone === '' || strlen($phone) < 10) {
            $this->log($participantId, $certId, $phone ?: 'N/A', 'failed', 'Participant has no valid phone number.');
            return ['status' => 'failed', 'message' => 'Participant has no valid phone number.'];
        }

        if (!$forceResend) {
            $alreadySent = Database::fetch(
                "SELECT id FROM notification_logs WHERE certificate_id = ? AND notification_type = 'whatsapp' AND status = 'sent' LIMIT 1",
                [$certId]
            );
            if ($alreadySent) {
                return ['status' => 'skipped', 'message' => 'WhatsApp notification already sent.'];
            }
        }

        $settings = SettingModel::all();
        $conf = (require dirname(__DIR__, 2) . '/config/services.php')['whatsapp'];

        $apiUrl = rtrim(!empty($settings['whatsapp_api_url']) ? $settings['whatsapp_api_url'] : $conf['api_url'], '/');
        $token = !empty($settings['whatsapp_access_token']) ? $settings['whatsapp_access_token'] : $conf['access_token'];
        $phoneId = !empty($settings['whatsapp_phone_number_id']) ? $settings['whatsapp_phone_number_id'] : $conf['phone_number_id'];
        $templateName = !empty($settings['whatsapp_template_name']) ? $settings['whatsapp_template_name'] : $conf['template_name'];
        $templateLang = !empty($settings['whatsapp_template_lang']) ? $settings['whatsapp_template_lang'] : $conf['template_lang'];

        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $rawToken = CertificateModel::createDownloadToken($certId, (int) ($appConfig['token_ttl_hours'] ?? 168));
        $downloadUrl = View::url('download.php?token=' . urlencode($rawToken));
        $eventDate = Security::formatEventDateRange($certificate['start_date'] ?? '', $certificate['end_date'] ?? null);

        // Approved WhatsApp Business Cloud API template message payload
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $templateLang],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $certificate['full_name']],
                            ['type' => 'text', 'text' => $certificate['event_name']],
                            ['type' => 'text', 'text' => $eventDate],
                            ['type' => 'text', 'text' => $downloadUrl],
                        ],
                    ],
                ],
            ],
        ];

        $endpoint = "{$apiUrl}/{$phoneId}/messages";
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 15,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError !== '') {
            $this->log($participantId, $certId, $phone, 'failed', 'cURL error: ' . $curlError);
            return ['status' => 'failed', 'message' => 'WhatsApp API connection error.'];
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            $this->log($participantId, $certId, $phone, 'sent', (string) $response, true);
            return ['status' => 'sent', 'message' => 'WhatsApp message sent to ' . $phone];
        }

        $this->log($participantId, $certId, $phone, 'failed', "HTTP {$httpCode}: " . (string) $response);
        return ['status' => 'failed', 'message' => "WhatsApp API returned HTTP {$httpCode}"];
    }

    private function log(int $participantId, int $certId, string $recipient, string $status, string $response, bool $sent = false): void
    {
        Database::insert(
            'INSERT INTO notification_logs (participant_id, certificate_id, notification_type, recipient, status, provider_response, sent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $participantId,
                $certId,
                'whatsapp',
                $recipient,
                $status,
                $response,
                $sent ? date('Y-m-d H:i:s') : null,
            ]
        );
    }
}
