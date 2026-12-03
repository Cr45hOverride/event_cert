<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\SettingModel;
use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService
{
    public function generateCertificatePdf(array $certificate, bool $saveToStorage = true): string
    {
        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $publicPath = $appConfig['public_path'];
        $storagePath = $appConfig['storage_path'] . '/certificates';

        $logoDataUri = $this->imageToDataUri($publicPath . '/img/kismec.png');
        $signatureDataUri = $this->imageToDataUri($publicPath . '/img/signature.png');

        $settings = SettingModel::all();

        $templateData = [
            'certificate' => $certificate,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $signatureDataUri,
            'heading' => $settings['cert_heading'] ?? 'CERTIFICATE OF PARTICIPATION',
            'subheading' => $settings['cert_subheading'] ?? 'This is to proudly certify that',
            'bodyText' => $settings['cert_body_text'] ?? 'has successfully participated in the programme',
            'signatoryName' => $settings['cert_signatory_name'] ?? 'Ir. Ahmad Zaki bin Hassan',
            'signatoryTitle' => $settings['cert_signatory_title'] ?? 'Executive Director, KISMEC',
            'borderColor' => $settings['cert_border_color'] ?? '#0a2540',
            'accentColor' => $settings['cert_accent_color'] ?? '#1d4ed8',
        ];

        $html = $this->renderTemplate($templateData);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $cacheDir = $appConfig['storage_path'] . '/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            $options->set('tempDir', $cacheDir);
            $options->set('fontCache', $cacheDir);
        }

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $pdfBytes = $dompdf->output();

        if ($saveToStorage) {
            if (!is_dir($storagePath)) {
                @mkdir($storagePath, 0755, true);
            }
            if (is_dir($storagePath) && is_writable($storagePath)) {
                $safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['certificate_number']) . '.pdf';
                $fullPath = $storagePath . '/' . $safeFilename;
                @file_put_contents($fullPath, $pdfBytes);
            } else {
                error_log('PdfService warning: storage/certificates is not writable; serving PDF on-demand.');
            }
        }

        return $pdfBytes;
    }

    public function getPdfBytes(array $certificate): string
    {
        $appConfig = $GLOBALS['appConfig'] ?? require dirname(__DIR__, 2) . '/config/app.php';
        $storageDir = realpath($appConfig['storage_path'] . '/certificates');

        if (!empty($certificate['pdf_path']) && $storageDir !== false) {
            $candidate = realpath($appConfig['storage_path'] . '/certificates/' . basename($certificate['pdf_path']));
            if ($candidate !== false && str_starts_with($candidate, $storageDir) && is_file($candidate)) {
                $bytes = file_get_contents($candidate);
                if ($bytes !== false) {
                    return $bytes;
                }
            }
        }

        return $this->generateCertificatePdf($certificate, true);
    }

    private function renderTemplate(array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . '/Views/certificates/pdf_template.php';
        return (string) ob_get_clean();
    }

    private function imageToDataUri(string $path): ?string
    {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }
        $data = file_get_contents($path);
        if ($data === false) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            default => 'image/png',
        };
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }
}
