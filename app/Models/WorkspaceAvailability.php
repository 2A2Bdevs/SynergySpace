<?php
declare(strict_types=1);

class WorkspaceAvailability
{
    public function __construct(private PDO $database) {}

    public function forDates(int $workspaceId, string $from, string $through): array
    {
        $statement = $this->database->prepare(
            'SELECT availability_id, available_date, start_time, end_time, status
             FROM workspace_availability WHERE workspace_id = ? AND available_date BETWEEN ? AND ?
             ORDER BY available_date, start_time, availability_id'
        );
        $statement->execute([$workspaceId, $from, $through]);
        return $statement->fetchAll();
    }

    // A touching boundary is allowed; any overlapping interval is not.
    public function overlaps(int $workspaceId, string $date, string $start, string $end): bool
    {
        $statement = $this->database->prepare(
            'SELECT availability_id FROM workspace_availability
             WHERE workspace_id = ? AND available_date = ? AND start_time < ? AND end_time > ?
             LIMIT 1 FOR UPDATE'
        );
        $statement->execute([$workspaceId, $date, $end, $start]);
        return $statement->fetchColumn() !== false;
    }

    public function hasReservedTime(int $workspaceId, string $date, string $start, string $end): bool
    {
        $statement = $this->database->prepare(
            "SELECT booking_id FROM bookings
             WHERE workspace_id = ? AND booking_date = ? AND start_time < ? AND end_time > ?
             AND booking_status IN ('pending','approved','active') LIMIT 1 FOR UPDATE"
        );
        $statement->execute([$workspaceId, $date, $end, $start]);
        return $statement->fetchColumn() !== false;
    }

    public function add(int $workspaceId, string $date, string $start, string $end, string $status): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO workspace_availability (workspace_id, available_date, start_time, end_time, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$workspaceId, $date, $start, $end, $status]);
    }

    public function lockSlot(int $workspaceId, int $slotId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT availability_id, available_date, start_time, end_time, status
             FROM workspace_availability WHERE workspace_id = ? AND availability_id = ? FOR UPDATE'
        );
        $statement->execute([$workspaceId, $slotId]);
        return $statement->fetch() ?: null;
    }

    public function remove(int $workspaceId, int $slotId): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM workspace_availability WHERE workspace_id = ? AND availability_id = ?'
        );
        $statement->execute([$workspaceId, $slotId]);
    }
}
