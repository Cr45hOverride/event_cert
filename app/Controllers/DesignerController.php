<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\CertTemplateModel;
use App\Models\SettingModel;
use App\Services\PdfService;

class DesignerController
{
    public function index(): void
    {
        AuthMiddleware::requireSuperAdmin();

        $layout = CertTemplateModel::getLayout();
        $settings = SettingModel::all();
        $availableImages = $this->listAvailableImages();

        View::render('settings/designer', [
            'pageTitle' => 'Certificate Designer',
            'pageSubtitle' => 'Drag and position certificate fields, images, and QR code on A4 Landscape',
            'activeNav' => 'designer',
            'templateLayout' => $layout,
            'settings' => $settings,
            'availableImages' => $availableImages,
        ], 'layouts/admin');
    }

    public function handlePost(): void
    {
        $admin = AuthMiddleware::requireSuperAdmin();
        Security::requireCsrf();

        $action = (string) ($_POST['action'] ?? 'save');

        if ($action === 'reset') {
            CertTemplateModel::resetLayout();
            AuditLogModel::record((int) $admin['id'], 'RESET', 'cert_designer', null, 'Reset certificate template layout to default');
            Session::setFlash('success', 'Certificate template layout reset to default.');
            View::redirect('settings/designer.php');
        }

        if ($action === 'upload_image') {
            $target = (string) ($_POST['upload_target'] ?? 'background');
            $uploadedRelPath = $this->handleImageUpload('image_file');
            if ($uploadedRelPath === null) {
                View::redirect('settings/designer.php');
            }

            $layout = CertTemplateModel::getLayout();
            if ($target === 'background') {
                $layout['background_image'] = $uploadedRelPath;
                $layout['background_enabled'] = true;
            } elseif ($target === 'logo_img' || $target === 'signature_img') {
                foreach ($layout['elements'] as &$el) {
                    if ($el['key'] === $target) {
                        $el['image_path'] = $uploadedRelPath;
                        $el['enabled'] = true;
                    }
                }
                unset($el);
            }

            CertTemplateModel::saveLayout($layout);
            AuditLogModel::record((int) $admin['id'], 'UPLOAD_IMAGE', 'cert_designer', null, "Uploaded {$target} image: {$uploadedRelPath}");
            Session::setFlash('success', 'Image uploaded and applied to template.');
            View::redirect('settings/designer.php');
        }

        $rawJson = (string) ($_POST['layout_json'] ?? '');
        $sanitized = $this->sanitizeLayoutJson($rawJson);
        if ($sanitized === null) {
            Session::setFlash('error', 'Invalid template layout data.');
            View::redirect('settings/designer.php');
        }

        if ($action === 'preview') {
            $pdfBytes = (new PdfService())->generateSamplePdf($sanitized);
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="certificate_preview.pdf"');
            header('Content-Length: ' . strlen($pdfBytes));
            echo $pdfBytes;
            exit;
        }

        CertTemplateModel::saveLayout($sanitized);
        AuditLogModel::record((int) $admin['id'], 'SAVE', 'cert_designer', null, 'Updated certificate template layout');
        Session::setFlash('success', 'Certificate layout saved! All PDF downloads now use the updated positions.');
        View::redirect('settings/designer.php');
    }

    private function sanitizeLayoutJson(string $rawJson): ?array
    {
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded) || !isset($decoded['elements']) || !is_array($decoded['elements'])) {
            return null;
        }

        $defaults = CertTemplateModel::defaultLayout();
        $defByKey = [];
        foreach ($defaults['elements'] as $d) {
            $defByKey[$d['key']] = $d;
        }

        $inByKey = [];
        foreach ($decoded['elements'] as $item) {
            if (!empty($item['key']) && isset($defByKey[$item['key']])) {
                $inByKey[$item['key']] = $item;
            }
        }

        $cleanElements = [];
        foreach ($defaults['elements'] as $def) {
            $k = $def['key'];
            $in = $inByKey[$k] ?? [];
            $el = $def;
            $el['enabled'] = !empty($in['enabled']);
            $el['x'] = max(0.0, min(290.0, round((float) ($in['x'] ?? $def['x']), 1)));
            $el['y'] = max(0.0, min(200.0, round((float) ($in['y'] ?? $def['y']), 1)));
            $el['width'] = max(5.0, min(297.0, round((float) ($in['width'] ?? $def['width']), 1)));

            if ($def['type'] === 'image' || $def['type'] === 'qr') {
                $el['height'] = max(5.0, min(210.0, round((float) ($in['height'] ?? $def['height'] ?? $el['width']), 1)));
                if ($def['type'] === 'image') {
                    $imgPath = trim((string) ($in['image_path'] ?? $def['image_path'] ?? ''));
                    if ($imgPath !== '' && !str_contains($imgPath, '..')) {
                        $el['image_path'] = ltrim(str_replace('\\', '/', $imgPath), '/');
                    }
                }
            } else {
                $font = (string) ($in['font'] ?? $def['font']);
                $el['font'] = in_array($font, ['Times', 'Helvetica', 'Courier'], true) ? $font : $def['font'];

                $style = (string) ($in['style'] ?? $def['style']);
                $el['style'] = in_array($style, ['', 'B', 'I', 'BI'], true) ? $style : $def['style'];

                $el['size'] = max(6.0, min(48.0, round((float) ($in['size'] ?? $def['size']), 1)));

                $color = trim((string) ($in['color'] ?? $def['color']));
                $el['color'] = preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : $def['color'];

                $align = (string) ($in['align'] ?? $def['align']);
                $el['align'] = in_array($align, ['L', 'C', 'R'], true) ? $align : $def['align'];

                $el['uppercase'] = !empty($in['uppercase']);
            }

            $cleanElements[] = $el;
        }

        $bgImg = trim((string) ($decoded['background_image'] ?? $defaults['background_image']));
        $bgImg = str_contains($bgImg, '..') ? $defaults['background_image'] : ltrim(str_replace('\\', '/', $bgImg), '/');

        $borderColor = trim((string) ($decoded['border_color'] ?? $defaults['border_color']));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $borderColor)) {
            $borderColor = $defaults['border_color'];
        }

        return [
            'background_image' => $bgImg,
            'background_enabled' => !empty($decoded['background_enabled']),
            'border_enabled' => !empty($decoded['border_enabled']),
            'border_color' => $borderColor,
            'elements' => $cleanElements,
        ];
    }

    private function handleImageUpload(string $field): ?string
    {
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::setFlash('error', 'Please choose a valid PNG or JPG image to upload.');
            return null;
        }

        $file = $_FILES[$field];
        if ((int) $file['size'] > 5 * 1024 * 1024) {
            Session::setFlash('error', 'Image must be 5 MB or smaller.');
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        $ext = match ($mime) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            default => null,
        };
        if ($ext === null) {
            Session::setFlash('error', 'Only PNG and JPEG images are allowed.');
            return null;
        }

        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $targetDir = $appConfig['public_path'] . '/img/templates';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $filename = uniqid('cert_', true) . '.' . $ext;
        $dest = $targetDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Session::setFlash('error', 'Unable to save uploaded image. Check folder permissions on public/img/templates/.');
            return null;
        }

        return 'img/templates/' . $filename;
    }

    private function listAvailableImages(): array
    {
        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $imgDir = $appConfig['public_path'] . '/img';
        $list = [];

        if (is_dir($imgDir)) {
            $iter = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($imgDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($iter as $file) {
                if ($file->isFile()) {
                    $ext = strtolower($file->getExtension());
                    if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($appConfig['public_path']) + 1));
                        $list[] = $rel;
                    }
                }
            }
        }
        sort($list);
        return $list;
    }
}
