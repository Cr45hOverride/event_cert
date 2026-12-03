<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';

use App\Controllers\AuthController;
use App\Helpers\Bootstrap;

Bootstrap::init();

$controller = new AuthController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->login();
} else {
    $controller->showLogin();
}
