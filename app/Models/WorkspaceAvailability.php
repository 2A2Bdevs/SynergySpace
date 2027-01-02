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

    // Adjacent periods are allowed. In Phase 5B only same-status exceptions
    // conflict; a blocked period may overlap a special opening.
    public function overlaps(int $workspaceId, string $date, string $start, string $end, ?string $status = null): bool
    {
        $sql = 'SELECT availability_id FROM workspace_availability
                WHERE workspace_id = ? AND available_date = ? AND start_time < ? AND end_time > ?';
        $params = [$workspaceId, $date, $end, $start];
        if ($status !== null) {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        $statement = $this->database->prepare($sql . ' LIMIT 1 FOR UPDATE');
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }

    public function protectedBookings(int $workspaceId, string $from, ?string $through = null): array
    {
        $sql = "SELECT booking_id, booking_date, start_time, end_time FROM bookings
                WHERE workspace_id = ? AND booking_date >= ?
                AND NOT (booking_status='approved' AND payment_choice='online_demo' AND payment_status='pending' AND (COALESCE(payment_due_epoch,0)<=? OR CONCAT(booking_date,' ',start_time)<=?))
                AND ((booking_status='pending' AND CONCAT(booking_date,' ',start_time)>?)
                  OR (booking_status IN ('approved','active') AND CONCAT(booking_date,' ',end_time)>?))";
        $now=new DateTimeImmutable('now'); $clock = $now->format('Y-m-d H:i:s');
        $params = [$workspaceId, $from, $now->getTimestamp(), $clock, $clock, $clock];
        if ($through !== null) {
            $sql .= ' AND booking_date <= ?';
            $params[] = $through;
        }
        $statement = $this->database->prepare($sql . ' ORDER BY booking_date, start_time, booking_id FOR UPDATE');
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function hasReservedTime(int $workspaceId, string $date, string $start, string $end): bool
    {
        $statement = $this->database->prepare(
            "SELECT booking_id FROM bookings
             WHERE workspace_id = ? AND booking_date = ? AND start_time < ? AND end_time > ?
             AND NOT (booking_status='approved' AND payment_choice='online_demo' AND payment_status='pending' AND (COALESCE(payment_due_epoch,0)<=? OR CONCAT(booking_date,' ',start_time)<=?))
                AND ((booking_status='pending' AND CONCAT(booking_date,' ',start_time)>?)
                  OR (booking_status IN ('approved','active') AND CONCAT(booking_date,' ',end_time)>?)) LIMIT 1 FOR UPDATE"
        );
        $now=new DateTimeImmutable('now'); $clock = $now->format('Y-m-d H:i:s');
        $statement->execute([$workspaceId, $date, $end, $start, $now->getTimestamp(), $clock, $clock, $clock]);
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
