<?php
declare(strict_types=1);

require_once __DIR__ . '/../Middleware/AdminMiddleware.php';
require_once __DIR__ . '/../Services/WorkspaceService.php';

class WorkspaceController
{
    private WorkspaceService $workspaceService;

    public function __construct(
        WorkspaceService $workspaceService
    ) {
        $this->workspaceService = $workspaceService;
    }

    public function create(): array
    {
        $ownerId = AuthMiddleware::userId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => ''
            ];
        }

        try {
            AuthSession::requireCsrf();
            $workspaceId = $this->workspaceService->createWorkspace(
    $ownerId,
    $_POST['title'] ?? '',
    $_POST['description'] ?? '',
    $_POST['workspace_type'] ?? '',
    $_POST['address'] ?? '',
    $_POST['city'] ?? '',
    $_POST['latitude'] ?? '',
    $_POST['longitude'] ?? '',
    $_POST['hourly_rate'] ?? '',
    $_POST['daily_rate'] ?? '',
    $_POST['monthly_rate'] ?? '',
    $_POST['capacity'] ?? '',
    $_POST['status'] ?? 'draft'
);

            return [
                'success' => true,
                'message' => 'Workspace saved. Submitted listings need administrator verification before public booking. ID: ' . $workspaceId,
                'workspace_id' => $workspaceId
            ];

        } catch (Throwable $exception) {
            return [
                'success' => false,
                'message' => $exception->getMessage()
            ];
        }
    }


    public function list(): array
{
    $city = is_string($_GET['city'] ?? null) ? $_GET['city'] : '';

    return [
        'success' => true,
        'message' => '',
        'workspaces' =>
            $this->workspaceService->getPublishedWorkspaces($city)
    ];
}

public function details(): array
{
    $workspaceId = filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );

    if (!$workspaceId) {
        return [
            'success' => false,
            'message' => 'Invalid workspace ID.',
            'workspace' => null
        ];
    }

    $workspace = $this->workspaceService->getWorkspace(
        $workspaceId
    );
    if ($workspace && ($workspace['status'] !== 'published' || $workspace['verification_status'] !== 'verified' || $workspace['owner_status'] !== 'active')) {
        $viewer = AuthMiddleware::currentUser();
        if (!$viewer || ((int) $viewer['user_id'] !== (int) $workspace['owner_id'] && !AdminMiddleware::isAdmin((int)$viewer['user_id']))) {
            $workspace = null;
        }
    }

    return [
        'success' => $workspace !== null,
        'message' => $workspace
            ? ''
            : 'Workspace not found.',
        'workspace' => $workspace
    ];
}

}