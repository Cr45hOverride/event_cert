<?php
declare(strict_types=1);

use App\Helpers\Env;

$rootPath = dirname(__DIR__);
Env::load($rootPath . '/.env');

// Auto-detect base URL for both XAMPP subdirectories and cPanel production domains
$detectBaseUrl = static function (): string {
    $configured = Env::get('APP_URL', '');
    if ($configured !== null && trim($configured) !== '') {
        return rtrim(trim($configured), '/');
    }

    if (php_sapi_name() === 'cli' || empty($_SERVER['HTTP_HOST'])) {
        return 'http://localhost/event_cert/public';
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $publicPos = strpos($scriptName, '/public/');
    if ($publicPos !== false) {
        $basePath = substr($scriptName, 0, $publicPos + 7);
    } else {
        $dir = rtrim(dirname($scriptName), '/');
        // Handle subdirectories inside public/ (e.g. /events/index.php)
        $knownSubdirs = ['/events', '/participants', '/attendance', '/certificates', '/reports', '/guest', '/users', '/settings', '/logs'];
        foreach ($knownSubdirs as $sub) {
            if (str_ends_with($dir, $sub)) {
                $dir = substr($dir, 0, -strlen($sub));
                break;
            }
        }
        $basePath = $dir;
    }

    return rtrim($scheme . '://' . $host . $basePath, '/');
};

return [
    'name' => Env::get('APP_NAME', 'KISMEC Certificate Management System'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => $detectBaseUrl(),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Kuala_Lumpur'),
    'root_path' => $rootPath,
    'public_path' => $rootPath . '/public',
    'storage_path' => $rootPath . '/storage',
    'session_name' => 'kismec_cert_session',
    'token_ttl_hours' => 168, // 7 days for email/WhatsApp download links
    'rate_limit' => [
        'max_attempts' => 10,
        'window_seconds' => 300, // 5 minutes
        'block_seconds' => 600,  // 10 minutes
    ],
];
