<?php
declare(strict_types=1);

use App\Helpers\Env;

return [
    'mail' => [
        'host' => Env::get('MAIL_HOST', ''),
        'port' => (int) Env::get('MAIL_PORT', '587'),
        'username' => Env::get('MAIL_USERNAME', ''),
        'password' => Env::get('MAIL_PASSWORD', ''),
        'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
        'from_address' => Env::get('MAIL_FROM_ADDRESS', 'noreply@kismec.org.my'),
        'from_name' => Env::get('MAIL_FROM_NAME', 'KISMEC Certificate Portal'),
    ],
    'whatsapp' => [
        'api_url' => Env::get('WHATSAPP_API_URL', 'https://graph.facebook.com/v20.0'),
        'access_token' => Env::get('WHATSAPP_ACCESS_TOKEN', ''),
        'phone_number_id' => Env::get('WHATSAPP_PHONE_NUMBER_ID', ''),
        'template_name' => Env::get('WHATSAPP_TEMPLATE_NAME', 'kismec_certificate_ready'),
        'template_lang' => Env::get('WHATSAPP_TEMPLATE_LANG', 'en'),
    ],
    'certificate' => [
        'prefix' => Env::get('CERT_PREFIX', 'KISMEC'),
        'signatory_name' => Env::get('CERT_SIGNATORY_NAME', 'Ir. Ahmad Zaki bin Hassan'),
        'signatory_title' => Env::get('CERT_SIGNATORY_TITLE', 'Executive Director, KISMEC'),
        'heading' => Env::get('CERT_HEADING', 'CERTIFICATE OF PARTICIPATION'),
    ],
];
