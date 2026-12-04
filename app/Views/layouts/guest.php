<?php
use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Models\SettingModel;

$flash = Session::getFlash();
$pdpaNotice = SettingModel::get('pdpa_notice', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::e($pageTitle ?? 'KISMEC Digital Certificate Portal') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= View::asset('css/glass.css') ?>" rel="stylesheet">
</head>
<body class="guest-hero">
<nav class="navbar navbar-expand-md glass-header py-2 py-md-3">
    <div class="container">
        <a href="<?= View::url('index.php') ?>" class="navbar-brand d-flex align-items-center gap-2 gap-sm-3 text-decoration-none me-2 py-0">
            <img src="<?= View::url('img/kismec.png') ?>" alt="KISMEC Logo" class="guest-brand-logo">
            <div>
                <div class="fw-bold text-dark lh-sm fs-6">KISMEC</div>
                <small class="text-muted d-block lh-sm guest-brand-sub">Digital Certificate Portal</small>
            </div>
        </a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                data-bs-target="#guestNavMenu" aria-controls="guestNavMenu" aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end mt-3 mt-md-0" id="guestNavMenu">
            <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center gap-2">
                <a href="<?= View::url('index.php') ?>" class="btn btn-sm btn-kismec rounded-pill px-3 py-2 py-md-1">
                    <i class="bi bi-person-plus me-1"></i>Event Registration
                </a>
                <a href="<?= View::url('cert.php') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-2 py-md-1">
                    <i class="bi bi-award me-1"></i>Retrieve Certificate
                </a>
                <a href="<?= View::url('login.php') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-2 py-md-1">
                    <i class="bi bi-shield-lock me-1"></i>Admin Login
                </a>
            </div>
        </div>
    </div>
</nav>

<main class="container my-auto py-3 py-sm-4 py-lg-5">
    <?php if (!empty($flash['error'])): ?>
        <div class="alert alert-danger glass-panel mx-auto mb-4" style="max-width: 780px;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= Security::e($flash['error']) ?>
        </div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="py-3 text-center text-muted small">
    <div class="container" style="max-width: 820px;">
        <?php if ($pdpaNotice): ?>
            <p class="mb-2 opacity-75"><i class="bi bi-shield-check me-1"></i><?= Security::e($pdpaNotice) ?></p>
        <?php endif; ?>
        <div>&copy; <?= date('Y') ?> KISMEC. All rights reserved.</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= View::asset('js/app.js') ?>"></script>
</body>
</html>
