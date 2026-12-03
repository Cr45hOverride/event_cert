<?php
use App\Helpers\Security;
use App\Helpers\View;
?>
<div class="glass-card p-4 p-md-5">
    <div class="text-center mb-4">
        <img src="<?= View::url('img/kismec.png') ?>" alt="KISMEC Logo" style="height: 54px;" class="mb-3">
        <h2 class="h4 fw-bold mb-1">Administrator Sign In</h2>
        <p class="text-muted small mb-0">KISMEC Certificate Management System</p>
    </div>

    <form method="post" action="<?= View::url('login.php') ?>" autocomplete="off">
        <?= Security::csrfField() ?>
        <div class="mb-3">
            <label for="username" class="form-label fw-semibold">Username</label>
            <div class="input-group">
                <span class="input-group-text bg-white bg-opacity-75"><i class="bi bi-person"></i></span>
                <input type="text" class="form-control" id="username" name="username" required autofocus placeholder="Enter your username">
            </div>
        </div>
        <div class="mb-4">
            <label for="password" class="form-label fw-semibold">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-white bg-opacity-75"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control" id="password" name="password" required placeholder="Enter your password">
            </div>
        </div>
        <button type="submit" class="btn btn-kismec w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
        </button>
    </form>

    <div class="text-center mt-4 pt-3 border-top border-secondary-subtle">
        <a href="<?= View::url('cert.php') ?>" class="text-decoration-none small">
            <i class="bi bi-arrow-left me-1"></i>Back to Guest Certificate Portal
        </a>
    </div>
</div>
