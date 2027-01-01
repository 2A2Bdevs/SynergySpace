<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/Workspace.php';
require_once __DIR__ . '/../Models/WorkspaceImage.php';

class WorkspaceImageService
{
    private Workspace $workspaceModel;
    private WorkspaceImage $imageModel;
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
        $this->workspaceModel = new Workspace($database);
        $this->imageModel = new WorkspaceImage($database);
    }

    public function upload(
        int $ownerId,
        int $workspaceId,
        array $uploadedFile
    ): int {
        $workspace = $this->workspaceModel->findById(
            $workspaceId
        );

        if (!$workspace) {
            throw new InvalidArgumentException(
                'Workspace not found.'
            );
        }

        if ((int) $workspace['owner_id'] !== $ownerId) {
            throw new RuntimeException(
                'You are not allowed to upload images to this workspace.'
            );
        }


        $existingImages = $this->imageModel->getForWorkspace(
        $workspaceId
        );

        if (count($existingImages) >= 10) {
            throw new RuntimeException(
            'A workspace cannot have more than 10 images.'
             );
        }


        if (
            !isset($uploadedFile['error']) ||
            $uploadedFile['error'] !== UPLOAD_ERR_OK
        ) {
            throw new InvalidArgumentException(
                'Please select a valid image.'
            );
        }

        if ((int) $uploadedFile['size'] > 5 * 1024 * 1024) {
            throw new InvalidArgumentException(
                'The image must be smaller than 5 MB.'
            );
        }

        $temporaryPath = $uploadedFile['tmp_name'];

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($fileInfo === false) {
            throw new RuntimeException(
                'Unable to inspect the uploaded file.'
            );
        }

        $mimeType = finfo_file($fileInfo, $temporaryPath);
        finfo_close($fileInfo);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            throw new InvalidArgumentException(
                'Only JPG, PNG and WebP images are allowed.'
            );
        }

        $extension = $allowedTypes[$mimeType];

        $fileName = bin2hex(random_bytes(16))
            . '.'
            . $extension;

        $uploadDirectory = __DIR__
            . '/../../public/uploads/workspaces';

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0755, true);
        }

        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException(
                'The image could not be uploaded.'
            );
        }

        $isPrimary = count($existingImages) === 0;

        $relativePath = 'uploads/workspaces/' . $fileName;

        try {
            return $this->imageModel->create(
                $workspaceId,
                $relativePath,
                $isPrimary
            );
        } catch (Throwable $exception) {
            if (file_exists($destination)) {
                unlink($destination);
            }

            throw $exception;
        }
    }

    public function canManage(int $ownerId, int $workspaceId): bool
    {
        $workspace = $this->workspaceModel->findById($workspaceId);
        return $workspace !== null && (int) $workspace['owner_id'] === $ownerId;
    }

    public function getImages(int $workspaceId): array
    {
        return $this->imageModel->getForWorkspace($workspaceId);
    }
}