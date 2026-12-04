<?php
use App\Helpers\Security;
use App\Helpers\Session;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;

$user = AuthMiddleware::currentUser();
$activeNav = $activeNav ?? '';
$flash = Session::getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::e($pageTitle ?? 'Dashboard') ?> | KISMEC Certificate System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= View::asset('css/glass.css') ?>" rel="stylesheet">
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <img src="<?= View::url('img/kismec.png') ?>" alt="KISMEC Logo">
            <div>
                <div class="fw-bold text-white lh-sm">KISMEC</div>
                <small class="text-info opacity-75" style="font-size: 0.72rem;">Certificate Portal</small>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="sidebar-section-label">Overview</div>
            <a href="<?= View::url('dashboard.php') ?>" class="sidebar-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>

            <div class="sidebar-section-label">Management</div>
            <?php if (AuthMiddleware::hasPermission('events')): ?>
            <a href="<?= View::url('events/index.php') ?>" class="sidebar-link <?= $activeNav === 'events' ? 'active' : '' ?>">
                <i class="bi bi-calendar-event"></i><span>Events</span>
            </a>
            <?php endif; ?>

            <?php if (AuthMiddleware::hasPermission('participants')): ?>
            <a href="<?= View::url('participants/index.php') ?>" class="sidebar-link <?= $activeNav === 'participants' ? 'active' : '' ?>">
                <i class="bi bi-people"></i><span>Participants</span>
            </a>
            <?php endif; ?>

            <?php if (AuthMiddleware::hasPermission('attendance')): ?>
            <a href="<?= View::url('attendance/index.php') ?>" class="sidebar-link <?= $activeNav === 'attendance' ? 'active' : '' ?>">
                <i class="bi bi-clipboard-check"></i><span>Attendance</span>
            </a>
            <?php endif; ?>

            <?php if (AuthMiddleware::hasPermission('certificates')): ?>
            <a href="<?= View::url('certificates/index.php') ?>" class="sidebar-link <?= $activeNav === 'certificates' ? 'active' : '' ?>">
                <i class="bi bi-award"></i><span>Certificates</span>
            </a>
            <?php endif; ?>

            <?php if (AuthMiddleware::hasPermission('notifications')): ?>
            <a href="<?= View::url('certificates/notifications.php') ?>" class="sidebar-link <?= $activeNav === 'notifications' ? 'active' : '' ?>">
                <i class="bi bi-send-check"></i><span>Notifications</span>
            </a>
            <?php endif; ?>

            <?php if (AuthMiddleware::hasPermission('reports')): ?>
            <a href="<?= View::url('reports/index.php') ?>" class="sidebar-link <?= $activeNav === 'reports' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i><span>Reports</span>
            </a>
            <?php endif; ?>

            <?php if (AuthMiddleware::isSuperAdmin()): ?>
            <div class="sidebar-section-label">Administration</div>
            <a href="<?= View::url('users/index.php') ?>" class="sidebar-link <?= $activeNav === 'users' ? 'active' : '' ?>">
                <i class="bi bi-person-badge"></i><span>Users &amp; Roles</span>
            </a>
            <a href="<?= View::url('settings/index.php') ?>" class="sidebar-link <?= $activeNav === 'settings' ? 'active' : '' ?>">
                <i class="bi bi-sliders"></i><span>System Settings</span>
            </a>
            <a href="<?= View::url('settings/designer.php') ?>" class="sidebar-link <?= $activeNav === 'designer' ? 'active' : '' ?>">
                <i class="bi bi-aspect-ratio"></i><span>Certificate Designer</span>
            </a>
            <a href="<?= View::url('logs/index.php') ?>" class="sidebar-link <?= $activeNav === 'logs' ? 'active' : '' ?>">
                <i class="bi bi-shield-check"></i><span>Audit Logs</span>
            </a>
            <?php endif; ?>

            <div class="sidebar-section-label">Public</div>
            <a href="<?= View::url('index.php') ?>" target="_blank" class="sidebar-link">
                <i class="bi bi-box-arrow-up-right"></i><span>Guest Portal</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="text-truncate me-2">
                    <div class="fw-semibold text-white text-truncate"><?= Security::e($user['name'] ?? '') ?></div>
                    <small class="text-info"><?= ($user['role'] ?? '') === 'super_admin' ? 'Super Admin' : 'Staff Admin' ?></small>
                </div>
                <a href="<?= View::url('logout.php') ?>" class="btn btn-sm btn-outline-light" title="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <div class="app-main">
        <header class="glass-header app-topbar px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h5 mb-0 fw-bold text-dark"><?= Security::e($pageTitle ?? 'Dashboard') ?></h1>
                    <?php if (!empty($pageSubtitle)): ?>
                        <small class="text-muted"><?= Security::e($pageSubtitle) ?></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2 d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-person-circle"></i>
                    <?= Security::e($user['username'] ?? '') ?>
                </span>
                <a href="<?= View::url('logout.php') ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            <?php if (!empty($flash['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss glass-panel border-success-subtle" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= Security::e($flash['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($flash['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show glass-panel border-danger-subtle" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= Security::e($flash['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($flash['warning'])): ?>
                <div class="alert alert-warning alert-dismissible fade show glass-panel border-warning-subtle" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i><?= Security::e($flash['warning']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= View::asset('js/app.js') ?>"></script>
</body>
</html>
