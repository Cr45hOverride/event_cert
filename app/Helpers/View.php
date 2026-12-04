<?php
declare(strict_types=1);

namespace App\Helpers;

class View
{
    public static function url(string $path = ''): string
    {
        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $base = rtrim($appConfig['url'], '/');
        $clean = ltrim($path, '/');
        return $clean === '' ? $base . '/' : $base . '/' . $clean;
    }

    public static function asset(string $path): string
    {
        return self::url('assets/' . ltrim($path, '/'));
    }

    public static function redirect(string $path): never
    {
        $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : self::url($path);
        header('Location: ' . $target);
        exit;
    }

    public static function render(string $_view, array $_data = [], ?string $_layout = 'layouts/admin'): void
    {
        $viewsDir = dirname(__DIR__) . '/Views/';
        $viewFile = $viewsDir . str_replace('.', '/', $_view) . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$_view}");
        }

        extract($_data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($_layout !== null) {
            $layoutFile = $viewsDir . $_layout . '.php';
            if (!is_file($layoutFile)) {
                throw new \RuntimeException("Layout not found: {$_layout}");
            }
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}
