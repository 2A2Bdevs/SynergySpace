<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/WorkspaceService.php';
require_once __DIR__ . '/../app/Controllers/WorkspaceController.php';

try {
    $database = getDatabaseConnection();

    $workspaceService = new WorkspaceService($database);

    $workspaceController = new WorkspaceController(
        $workspaceService
    );

    $result = $workspaceController->details();

    require_once __DIR__ . '/../views/pages/workspace-details.php';

} catch (Throwable $exception) {
    http_response_code(500);

    echo '<h1>Workspace details error</h1>';
    echo '<pre>';
    echo htmlspecialchars(
        $exception->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}