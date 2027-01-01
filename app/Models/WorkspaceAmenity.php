<?php
declare(strict_types=1);

class WorkspaceAmenity
{
    public function __construct(private PDO $database) {}

    public function catalog(): array
    {
        return $this->database->query(
            'SELECT amenity_id, amenity_name, description FROM amenities ORDER BY amenity_name'
        )->fetchAll();
    }

    public function forWorkspace(int $workspaceId): array
    {
        $statement = $this->database->prepare(
            'SELECT a.amenity_id, a.amenity_name, a.description
             FROM workspace_amenities wa JOIN amenities a ON a.amenity_id = wa.amenity_id
             WHERE wa.workspace_id = ? ORDER BY a.amenity_name'
        );
        $statement->execute([$workspaceId]);
        return $statement->fetchAll();
    }

    // Caller must hold the workspace row lock inside a transaction.
    public function replace(int $workspaceId, array $ids): void
    {
        $statement = $this->database->prepare('DELETE FROM workspace_amenities WHERE workspace_id = ?');
        $statement->execute([$workspaceId]);
        $statement = $this->database->prepare(
            'INSERT INTO workspace_amenities (workspace_id, amenity_id) VALUES (?, ?)'
        );
        foreach ($ids as $id) {
            $statement->execute([$workspaceId, $id]);
        }
    }
}
