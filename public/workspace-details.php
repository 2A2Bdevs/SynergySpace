<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Controllers/WorkspaceController.php';
require_once __DIR__ . '/../app/Services/WorkspaceSetupService.php';
require_once __DIR__ . '/../app/Models/WorkspaceImage.php';
require_once __DIR__ . '/../app/Helpers/WorkspaceCalendar.php';
require_once __DIR__ . '/../app/Services/BookingService.php';

try {
    $database = getDatabaseConnection();
    $controller = new WorkspaceController(new WorkspaceService($database));
    $result = $controller->details();
    $viewer = AuthMiddleware::currentUser();
    $calendar = WorkspaceCalendar::state($_GET);
    $window = $calendar['window'];
    $images = [];
    if ($result['workspace']) {
        $id = (int) $result['workspace']['workspace_id'];
        $result += (new WorkspaceSetupService($database))->publicInformation($id, $window);
        $bookingService = new BookingService($database);
        $bookingAccepting = $bookingService->accepting($result['workspace']);
        $result['effective_days'] = $bookingService->calendar($result['workspace'], $result['effective_days'], $window, BookingRules::now());
        foreach ((new WorkspaceImage($database))->getForWorkspace($id) as $image) {
            // Uploaded images use local paths. Never render an arbitrary URL or executable path.
            $path = (string) $image['image_path'];
            if (preg_match('~\Auploads/workspaces/[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp)\z~i', $path)
                && is_file(__DIR__ . '/' . $path)) {
                $images[] = $path;
            }
        }
    } else {
        http_response_code(404);
    }
    require __DIR__ . '/../views/pages/workspace-details.php';
} catch (Throwable $exception) {
    error_log('Workspace details failed: ' . get_class($exception));
    http_response_code(500);
    echo 'Could not load workspace details. Please try again.';
}
