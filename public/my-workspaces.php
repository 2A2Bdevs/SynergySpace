<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/WorkspaceSetupController.php';

try {
    AuthMiddleware::requireLogin();
    $controller = new WorkspaceSetupController(new WorkspaceSetupService(getDatabaseConnection()));
    $workspaces = $controller->list();
    require __DIR__ . '/../views/pages/my-workspaces.php';
} catch (Throwable $exception) {
    error_log('My workspaces failed: ' . get_class($exception));
    http_response_code(500);
    echo 'Could not load your workspaces. Please try again.';
}
