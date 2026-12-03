<?php
declare(strict_types=1);

namespace App\Helpers;

require_once __DIR__ . '/Polyfills.php';

use Throwable;

class Bootstrap
{
    public static function init(): void
    {
        $rootPath = dirname(__DIR__, 2);
        require_once $rootPath . '/vendor/autoload.php';

        $appConfig = require $rootPath . '/config/app.php';
        $GLOBALS['appConfig'] = $appConfig;

        date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Kuala_Lumpur');

        ini_set('log_errors', '1');
        ini_set('error_log', $appConfig['storage_path'] . '/logs/app.log');

        if (!empty($appConfig['debug'])) {
            error_reporting(E_ALL);
            ini_set('display_errors', '1');
        } else {
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
            ini_set('display_errors', '0');
        }

        set_exception_handler(static function (Throwable $e) use ($appConfig): void {
            error_log(sprintf(
                '[%s] %s in %s:%d%s%s',
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                PHP_EOL,
                $e->getTraceAsString()
            ));

            if (!headers_sent()) {
                http_response_code(500);
            }

            if (!empty($appConfig['debug'])) {
                echo '<pre style="font-family:monospace;padding:1rem;background:#111;color:#f88;">'
                    . Security::e($e->getMessage() . "\n\n" . $e->getTraceAsString())
                    . '</pre>';
            } else {
                echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>System Error</title></head>'
                    . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem;">'
                    . '<h2>An unexpected error occurred</h2>'
                    . '<p>Please try again later or contact the system administrator.</p>'
                    . '</body></html>';
            }
            exit(1);
        });

        Session::start();
    }
}
