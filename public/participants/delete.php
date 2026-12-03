<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Helpers/Bootstrap.php';
\App\Helpers\Bootstrap::init();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new \App\Controllers\ParticipantController())->delete((int) ($_POST['id'] ?? 0));
} else {
    \App\Helpers\View::redirect('participants/index.php');
}
