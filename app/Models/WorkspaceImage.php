<?php
declare(strict_types=1);

class WorkspaceImage
{
    private PDO $database;

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    public function create(
        int $workspaceId,
        string $imagePath,
        bool $isPrimary
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO workspace_images
                (workspace_id, image_path, is_primary)
             VALUES
                (:workspace_id, :image_path, :is_primary)'
        );

        $statement->execute([
            'workspace_id' => $workspaceId,
            'image_path' => $imagePath,
            'is_primary' => $isPrimary ? 1 : 0
        ]);

        return (int) $this->database->lastInsertId();
    }

    public function getForWorkspace(
        int $workspaceId
    ): array {
        $statement = $this->database->prepare(
            'SELECT *
             FROM workspace_images
             WHERE workspace_id = :workspace_id
             ORDER BY is_primary DESC, sort_order ASC, image_id ASC'
        );

        $statement->execute([
            'workspace_id' => $workspaceId
        ]);

        return $statement->fetchAll();
    }
}