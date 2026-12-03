<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';

use App\Helpers\Bootstrap;
use App\Helpers\Security;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\CertificateModel;
use App\Services\PdfService;

Bootstrap::init();

$certificate = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    if (!empty($_POST['token'])) {
        // Guest portal download via short-lived opaque token
        $rawToken = trim((string) $_POST['token']);
        $certificate = CertificateModel::verifyDownloadToken($rawToken);
    } elseif (!empty($_POST['certificate_id']) && AuthMiddleware::check()) {
        // Authenticated Admin/Staff download
        if (AuthMiddleware::hasPermission('certificates') || AuthMiddleware::hasPermission('participants') || AuthMiddleware::hasPermission('reports')) {
            $certId = (int) $_POST['certificate_id'];
            $candidate = CertificateModel::find($certId);
            if ($candidate && $candidate['status'] === 'active') {
                $certificate = $candidate;
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['token'])) {
    // Email / WhatsApp secure link download
    $rawToken = trim((string) $_GET['token']);
    $certificate = CertificateModel::verifyDownloadToken($rawToken);
}

if (!$certificate) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Download Unavailable</title></head>'
        . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem;background:#f1f5f9;">'
        . '<h2>Invalid or Expired Certificate Link</h2>'
        . '<p>Please return to the KISMEC Digital Certificate Portal to retrieve your certificate.</p>'
        . '<a href="' . Security::e(\App\Helpers\View::url('cert.php')) . '" style="color:#1d4ed8;">Return to Portal</a>'
        . '</body></html>';
    exit;
}

$pdfService = new PdfService();
$pdfBytes = $pdfService->getPdfBytes($certificate);

// Never use IC numbers in filenames
$safeFilename = preg_replace('/[^A-Za-z0-9_-]/', '_', $certificate['certificate_number']) . '.pdf';

AuditLogModel::record(
    AuthMiddleware::userId(),
    'DOWNLOAD',
    'certificates',
    (int) $certificate['id'],
    'Downloaded certificate ' . $certificate['certificate_number']
);

if (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $pdfBytes;
exit;
