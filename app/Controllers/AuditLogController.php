<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;

class AuditLogController
{
    public function index(): void
    {
        AuthMiddleware::requireSuperAdmin();

        $filters = [
            'module' => trim((string) ($_GET['module'] ?? '')),
            'search' => trim((string) ($_GET['search'] ?? '')),
        ];

        $logs = AuditLogModel::list($filters, 150, 0);

        View::render('logs/index', [
            'pageTitle' => 'System Audit Logs',
            'pageSubtitle' => 'Security and CRUD activity trail',
            'activeNav' => 'logs',
            'logs' => $logs,
            'filters' => $filters,
        ], 'layouts/admin');
    }
}
