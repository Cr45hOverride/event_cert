<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Helpers\View;
use App\Models\CertTemplateModel;
use App\Models\SettingModel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use setasign\Fpdi\Fpdi;

class PdfService
{
    public function generateCertificatePdf(array $certificate, bool $saveToStorage = false, ?array $overrideLayout = null): string
    {
        $rootPath = dirname(__DIR__, 2);
        require_once $rootPath . '/app/Libraries/fpdf/fpdf.php';
        require_once $rootPath . '/app/Libraries/fpdi/src/autoload.php';

        $appConfig = $GLOBALS['appConfig'] ?? require $rootPath . '/config/app.php';
        $publicPath = $appConfig['public_path'];
        $settings = SettingModel::all();
        $layout = $overrideLayout ?? CertTemplateModel::getLayout();

        $pdf = new Fpdi('L', 'mm', 'A4'); // A4 Landscape (297 x 210 mm)
        $pdf->AddPage();
        $pdf->SetAutoPageBreak(false);

        // 1. Background Image
        if (!empty($layout['background_enabled']) && !empty($layout['background_image'])) {
            $bgPath = $this->resolvePublicFile($publicPath, (string) $layout['background_image']);
            if ($bgPath !== null) {
                $pdf->Image($bgPath, 0, 0, 297, 210);
            }
        }

        // 2. Optional Inner Border
        if (!empty($layout['border_enabled'])) {
            [$r, $g, $b] = $this->hexToRgb((string) ($layout['border_color'] ?? '#DAA520'));
            $pdf->SetDrawColor($r, $g, $b);
            $pdf->SetLineWidth(0.9);
            $pdf->Rect(10, 10, 277, 190);
        }

        // Prepare live data values mapped by element key
        $values = $this->buildValueMap($certificate, $settings);
        $certNumber = (string) ($certificate['certificate_number'] ?? '');

        // 3. Render each enabled element from the layout
        foreach ($layout['elements'] ?? [] as $el) {
            if (empty($el['enabled'])) {
                continue;
            }

            $key = (string) ($el['key'] ?? '');
            $type = (string) ($el['type'] ?? 'text');
            $x = (float) ($el['x'] ?? 15.0);
            $y = (float) ($el['y'] ?? 15.0);
            $w = max(5.0, (float) ($el['width'] ?? 100.0));
            $h = max(5.0, (float) ($el['height'] ?? 18.0));

            if ($type === 'image') {
                $imgPath = $this->resolvePublicFile($publicPath, (string) ($el['image_path'] ?? ''));
                if ($imgPath !== null) {
                    $pdf->Image($imgPath, $x, $y, $w, $h);
                }
                continue;
            }

            if ($type === 'qr') {
                $opaqueRef = Security::encodeCertRef((int) ($certificate['id'] ?? 0));
                $verifyUrl = View::url('verify.php?ref=' . urlencode($opaqueRef));
                $this->drawQrCode($pdf, $verifyUrl, $x, $y, $w);

                $pdf->SetXY($x, $y + $w + 1.0);
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->SetTextColor(102, 102, 102);
                $pdf->Cell($w, 3, 'Verify This Cert', 0, 0, 'C');
                continue;
            }

            // Text element
            $text = (string) ($values[$key] ?? '');
            if ($text === '') {
                continue;
            }
            if (!empty($el['uppercase'])) {
                $text = strtoupper($text);
            }

            $font = in_array($el['font'] ?? 'Helvetica', ['Times', 'Helvetica', 'Courier'], true)
                ? (string) $el['font']
                : 'Helvetica';
            $style = in_array($el['style'] ?? '', ['', 'B', 'I', 'BI'], true)
                ? (string) $el['style']
                : '';
            $size = max(6.0, min(48.0, (float) ($el['size'] ?? 11.0)));
            $align = in_array($el['align'] ?? 'C', ['L', 'C', 'R'], true)
                ? (string) $el['align']
                : 'C';
            [$r, $g, $b] = $this->hexToRgb((string) ($el['color'] ?? '#1e293b'));

            $lineHeight = max(4.5, $size * 0.45);
            $pdf->SetFont($font, $style, $size);
            $pdf->SetTextColor($r, $g, $b);
            $pdf->SetXY($x, $y);
            $pdf->Cell($w, $lineHeight, $this->toLatin1($text), 0, 0, $align);
        }

        $pdfBytes = $pdf->Output('S');

        if ($saveToStorage && $certNumber !== '') {
            $storagePath = $appConfig['storage_path'] . '/certificates';
            if (!is_dir($storagePath)) {
                @mkdir($storagePath, 0755, true);
            }
            if (is_dir($storagePath) && is_writable($storagePath)) {
                $safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '_', $certNumber) . '.pdf';
                @file_put_contents($storagePath . '/' . $safeFilename, $pdfBytes);
            }
        }

        return $pdfBytes;
    }

    /**
     * Always generate PDF on the fly so latest layout & event dates appear immediately.
     */
    public function getPdfBytes(array $certificate): string
    {
        return $this->generateCertificatePdf($certificate, false);
    }

    public function generateSamplePdf(array $layout): string
    {
        $sampleCert = [
            'id' => 1,
            'full_name' => 'Ahmad bin Ali',
            'ic_number_normalized' => '900101021234',
            'event_name' => 'Industrial IoT & Automation Workshop',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
            'location' => 'KISMEC Training Centre, Kulim',
            'certificate_number' => 'KISMEC-' . date('Y') . '-000001',
            'generated_at' => date('Y-m-d H:i:s'),
        ];
        return $this->generateCertificatePdf($sampleCert, false, $layout);
    }

    private function buildValueMap(array $certificate, array $settings): array
    {
        $icFormatted = Security::formatIc($certificate['ic_number_normalized'] ?? ($certificate['ic_number'] ?? ''));
        $dateRange = Security::formatEventDateRange($certificate['start_date'] ?? '', $certificate['end_date'] ?? null);
        $location = trim((string) ($certificate['location'] ?? ''));
        $certNumber = (string) ($certificate['certificate_number'] ?? '');
        $issuedDate = date('d F Y', strtotime((string) ($certificate['generated_at'] ?? 'now')));

        return [
            'cert_heading' => (string) ($settings['cert_heading'] ?? 'CERTIFICATE OF PARTICIPATION'),
            'cert_subheading' => (string) ($settings['cert_subheading'] ?? 'This is to proudly certify that'),
            'participant_name' => (string) ($certificate['full_name'] ?? ''),
            'ic_number' => $icFormatted !== '' ? 'IC No: ' . $icFormatted : '',
            'cert_body_text' => (string) ($settings['cert_body_text'] ?? 'has successfully participated in the programme'),
            'event_name' => (string) ($certificate['event_name'] ?? ''),
            'event_meta' => 'held on ' . $dateRange . ($location !== '' ? ' at ' . $location : ''),
            'cert_number' => $certNumber !== '' ? 'Ref: ' . $certNumber : '',
            'issued_date' => 'Issued: ' . $issuedDate,
            'signatory_name' => (string) ($settings['cert_signatory_name'] ?? 'Ir. Ahmad Zaki bin Hassan'),
            'signatory_title' => (string) ($settings['cert_signatory_title'] ?? 'Executive Director, KISMEC'),
        ];
    }

    private function resolvePublicFile(string $publicPath, string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        $full = realpath($publicPath . '/' . $clean);
        $base = realpath($publicPath);
        if ($full === false || $base === false || !str_starts_with($full, $base) || !is_file($full)) {
            return null;
        }
        return $full;
    }

    private function hexToRgb(string $hex): array
    {
        $clean = ltrim(trim($hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
        }
        if (!preg_match('/^[0-9A-Fa-f]{6}$/', $clean)) {
            return [30, 41, 59];
        }
        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }

    private function toLatin1(string $text): string
    {
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
            if ($converted !== false) {
                return $converted;
            }
        }
        return $text;
    }

    private function drawQrCode(Fpdi $pdf, string $data, float $x, float $y, float $sizeMm): void
    {
        $options = new QROptions([
            'quietzoneSize' => 2,
        ]);
        $qr = new QRCode($options);
        $qr->addByteSegment($data);
        $matrix = $qr->getQRMatrix();
        $count = $matrix->getSize();
        if ($count <= 0) {
            return;
        }

        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x, $y, $sizeMm, $sizeMm, 'F');

        $cell = $sizeMm / $count;
        $pdf->SetFillColor(15, 23, 42);
        for ($row = 0; $row < $count; $row++) {
            for ($col = 0; $col < $count; $col++) {
                if ($matrix->check($col, $row)) {
                    $pdf->Rect($x + ($col * $cell), $y + ($row * $cell), $cell, $cell, 'F');
                }
            }
        }
    }
}
