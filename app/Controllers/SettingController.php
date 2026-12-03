<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\SettingModel;

class SettingController
{
    private const ALLOWED_KEYS = [
        'app_name',
        'cert_prefix',
        'cert_year',
        'cert_sequence_pad',
        'cert_heading',
        'cert_subheading',
        'cert_body_text',
        'cert_signatory_name',
        'cert_signatory_title',
        'cert_border_color',
        'cert_accent_color',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
        'mail_from_name',
        'whatsapp_enabled',
        'whatsapp_api_url',
        'whatsapp_access_token',
        'whatsapp_phone_number_id',
        'whatsapp_template_name',
        'whatsapp_template_lang',
        'pdpa_notice',
    ];

    public function index(): void
    {
        AuthMiddleware::requireSuperAdmin();
        View::render('settings/index', [
            'pageTitle' => 'System Settings',
            'pageSubtitle' => 'Configure certificate template, SMTP email, WhatsApp Cloud API, and PDPA notice',
            'activeNav' => 'settings',
            'settings' => SettingModel::all(),
        ], 'layouts/admin');
    }

    public function save(): void
    {
        $admin = AuthMiddleware::requireSuperAdmin();
        Security::requireCsrf();

        $updates = [];
        foreach (self::ALLOWED_KEYS as $key) {
            if ($key === 'whatsapp_enabled') {
                $updates[$key] = !empty($_POST['whatsapp_enabled']) ? '1' : '0';
                continue;
            }
            if ($key === 'mail_password' || $key === 'whatsapp_access_token') {
                $val = trim((string) ($_POST[$key] ?? ''));
                if ($val !== '') {
                    $updates[$key] = $val;
                }
                continue;
            }
            if (array_key_exists($key, $_POST)) {
                $updates[$key] = trim((string) $_POST[$key]);
            }
        }

        SettingModel::setMany($updates);
        AuditLogModel::record((int) $admin['id'], 'UPDATE', 'settings', null, 'Updated system settings');

        Session::setFlash('success', 'System settings saved successfully.');
        View::redirect('settings/index.php');
    }
}
