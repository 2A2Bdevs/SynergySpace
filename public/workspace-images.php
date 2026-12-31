<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Helpers/AuthSession.php';
AuthSession::start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/WorkspaceImageController.php';

try {
    $database = getDatabaseConnection();

    $imageService = new WorkspaceImageService($database);

    $imageController = new WorkspaceImageController(
        $imageService
    );

    $result = $imageController->manage();

    require_once __DIR__ . '/../views/pages/workspace-images.php';

} catch (Throwable $exception) {
    http_response_code(500);

    echo '<h1>Workspace image error</h1>';
    echo '<pre>';
    echo htmlspecialchars(
        $exception->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}