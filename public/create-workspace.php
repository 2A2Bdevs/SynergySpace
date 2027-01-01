<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/AuthSession.php';
AuthSession::start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/WorkspaceController.php';

try {
    $database = getDatabaseConnection();

    $workspaceService = new WorkspaceService($database);
    $workspaceController = new WorkspaceController(
        $workspaceService
    );

    $result = $workspaceController->create();

    if (($result['success'] ?? false) && isset($result['workspace_id'])) {
        AuthSession::flash('Workspace created. Add amenities, photos and availability below.', true);
        header('Location: /SynergySpace/public/workspace-settings.php?workspace_id=' . (int) $result['workspace_id'], true, 303);
        exit;
    }

    require_once __DIR__ . '/../views/pages/create-workspace.php';

} catch (Throwable $exception) {
    http_response_code(500);

    echo '<h1>Workspace error</h1>';
    echo '<pre>';
    echo htmlspecialchars(
        $exception->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}