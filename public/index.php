<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/Helpers/Bootstrap.php';
\App\Helpers\Bootstrap::init();
(new \App\Controllers\GuestController())->register();
