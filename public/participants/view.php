<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Helpers/Bootstrap.php';
\App\Helpers\Bootstrap::init();
(new \App\Controllers\ParticipantController())->view((int) ($_GET['id'] ?? 0));
