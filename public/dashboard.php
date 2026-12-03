<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';

use App\Controllers\DashboardController;
use App\Helpers\Bootstrap;

Bootstrap::init();
(new DashboardController())->index();
