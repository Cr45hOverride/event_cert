<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/Helpers/Bootstrap.php';
\App\Helpers\Bootstrap::init();
$id = (int) ($_GET['id'] ?? 0);
$c = new \App\Controllers\ParticipantController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $c->update($id);
} else {
    $c->editForm($id);
}
