<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Controllers/WorkspaceSetupController.php';

try {
    AuthMiddleware::requireLogin();
    $controller = new WorkspaceSetupController(new WorkspaceSetupService(getDatabaseConnection()));
    $result = $controller->manage();
    require __DIR__ . '/../views/pages/workspace-settings.php';
} catch (Throwable $exception) {
    error_log('Workspace settings failed: ' . get_class($exception));
    http_response_code(500);
    echo 'Could not load workspace settings. Please try again.';
}
