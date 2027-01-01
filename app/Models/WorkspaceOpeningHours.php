<?php
declare(strict_types=1);

class WorkspaceOpeningHours
{
    public function __construct(private PDO $database) {}

    public function forWorkspace(int $workspaceId): array
    {
        $statement = $this->database->prepare(
            'SELECT day_of_week, effective_from, start_time, end_time
             FROM workspace_opening_hours WHERE workspace_id = ? ORDER BY day_of_week'
        );
        $statement->execute([$workspaceId]);
        return $statement->fetchAll();
    }

    // Caller must hold the workspace row lock and use a transaction.
    public function replace(int $workspaceId, array $rows): void
    {
        $statement = $this->database->prepare('DELETE FROM workspace_opening_hours WHERE workspace_id = ?');
        $statement->execute([$workspaceId]);
        $statement = $this->database->prepare(
            'INSERT INTO workspace_opening_hours (workspace_id, day_of_week, effective_from, start_time, end_time)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($rows as $row) {
            $statement->execute([
                $workspaceId, $row['day_of_week'], $row['effective_from'], $row['start_time'], $row['end_time']
            ]);
        }
    }
}
