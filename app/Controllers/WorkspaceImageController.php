<?php
declare(strict_types=1);

require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Services/WorkspaceImageService.php';

class WorkspaceImageController
{
    private WorkspaceImageService $imageService;

    public function __construct(
        WorkspaceImageService $imageService
    ) {
        $this->imageService = $imageService;
    }

    public function manage(): array
    {
        $ownerId = AuthMiddleware::userId();

        $workspaceId = filter_input(
            INPUT_GET,
            'workspace_id',
            FILTER_VALIDATE_INT
        );

        if (!$workspaceId) {
            return [
                'success' => false,
                'message' => 'Invalid workspace ID.',
                'images' => [],
                'workspaceId' => null
            ];
        }

        if (!$this->imageService->canManage($ownerId, $workspaceId)) {
            return [
                'success' => false, 'message' => 'Workspace not found or access denied.',
                'images' => [], 'workspaceId' => null
            ];
        }

        $message = '';
        $success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                AuthSession::requireCsrf();
                $this->imageService->upload(
                    $ownerId,
                    $workspaceId,
                    $_FILES['workspace_image'] ?? []
                );

                $success = true;
                $message = 'Image uploaded successfully.';

            } catch (Throwable $exception) {
                $message = $exception->getMessage();
            }
        }

        return [
            'success' => $success,
            'message' => $message,
            'images' => $this->imageService->getImages(
                $workspaceId
            ),
            'workspaceId' => $workspaceId
        ];
    }
}