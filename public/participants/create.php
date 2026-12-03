<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Helpers/Bootstrap.php';
\App\Helpers\Bootstrap::init();
$c = new \App\Controllers\ParticipantController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c->store();
} else {
    $c->createForm();
}
