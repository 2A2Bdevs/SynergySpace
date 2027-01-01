<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/Workspace.php';
require_once __DIR__ . '/../Models/WorkspaceAmenity.php';
require_once __DIR__ . '/../Models/WorkspaceAvailability.php';
require_once __DIR__ . '/WorkspaceSchedule.php';
require_once __DIR__ . '/EmailService.php';

class WorkspaceSetupService
{
    private Workspace $workspaces;
    private WorkspaceAmenity $amenities;
    private WorkspaceAvailability $availability;

    public function __construct(private PDO $database)
    {
        $this->workspaces = new Workspace($database);
        $this->amenities = new WorkspaceAmenity($database);
        $this->availability = new WorkspaceAvailability($database);
    }

    public function ownerWorkspaces(int $ownerId): array
    {
        return $this->workspaces->findByOwner($ownerId);
    }

    public function settings(int $ownerId, int $workspaceId, array $window): ?array
    {
        $workspace = $this->workspaces->findById($workspaceId);
        if (!$workspace || (int) $workspace['owner_id'] !== $ownerId) {
            return null;
        }
        return [
            'workspace' => $workspace,
            'catalog' => $this->amenities->catalog(),
            'amenities' => $this->amenities->forWorkspace($workspaceId),
            'slots' => $this->availability->forDates($workspaceId, $window['from'], $window['through'])
        ];
    }

    // Only call after the existing public-details visibility check succeeds.
    public function publicInformation(int $workspaceId, array $window): array
    {
        return [
            'amenities' => $this->amenities->forWorkspace($workspaceId),
            'slots' => $this->availability->forDates($workspaceId, $window['from'], $window['through'])
        ];
    }

    // All writes acquire user then workspace locks (also used by Phase 4 account management).
    // The future booking service must acquire the workspace lock before availability checks.
    private function mutate(int $ownerId, int $workspaceId, callable $operation): mixed
    {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'SELECT account_status, email_verified_at, email_verification_method FROM users WHERE user_id = ? FOR UPDATE'
            );
            $statement->execute([$ownerId]);
            $user = $statement->fetch();
            if (!$user || $user['account_status'] !== 'active' || !EmailService::verificationAccepted($user)) {
                throw new DomainException('Your account is not eligible to manage workspaces. Log in again.');
            }
            $statement = $this->database->prepare(
                'SELECT owner_id FROM workspaces WHERE workspace_id = ? FOR UPDATE'
            );
            $statement->execute([$workspaceId]);
            $owner = $statement->fetchColumn();
            if ($owner === false || (int) $owner !== $ownerId) {
                throw new DomainException('Workspace not found or access denied.');
            }
            $result = $operation();
            $this->database->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function saveAmenities(int $ownerId, int $workspaceId, mixed $input): void
    {
        if (!is_array($input) || count($input) > 500) {
            throw new InvalidArgumentException('Invalid amenity selection.');
        }
        $ids = [];
        foreach ($input as $value) {
            if (!is_string($value) && !is_int($value)) {
                throw new InvalidArgumentException('Invalid amenity selection.');
            }
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new InvalidArgumentException('Invalid amenity selection.');
            }
            $ids[$id] = $id;
        }
        $this->mutate($ownerId, $workspaceId, function () use ($workspaceId, $ids): void {
            $valid = array_map('intval', array_column($this->amenities->catalog(), 'amenity_id'));
            foreach ($ids as $id) {
                if (!in_array($id, $valid, true)) {
                    throw new InvalidArgumentException('An amenity no longer exists. Refresh and try again.');
                }
            }
            $this->amenities->replace($workspaceId, $ids);
        });
    }

    public function addSlots(int $ownerId, int $workspaceId, string $first, string $last,
        string $start, string $end, string $status): int
    {
        $dates = WorkspaceSchedule::dates($first, $last);
        [$start, $end] = WorkspaceSchedule::timeRange($start, $end);
        if (!in_array($status, ['available', 'blocked'], true)) {
            throw new InvalidArgumentException('Select available or blocked.');
        }
        return $this->mutate($ownerId, $workspaceId, function () use ($workspaceId, $dates, $start, $end, $status): int {
            foreach ($dates as $date) {
                if ($this->availability->overlaps($workspaceId, $date, $start, $end)) {
                    throw new DomainException('An existing time slot overlaps on ' . $date . '. No dates were added.');
                }
                if ($status === 'blocked' && $this->availability->hasReservedTime($workspaceId, $date, $start, $end)) {
                    throw new DomainException('There is a pending or confirmed booking on ' . $date . '. No dates were added.');
                }
                $this->availability->add($workspaceId, $date, $start, $end, $status);
            }
            return count($dates);
        });
    }

    public function removeSlot(int $ownerId, int $workspaceId, int $slotId): void
    {
        $this->mutate($ownerId, $workspaceId, function () use ($workspaceId, $slotId): void {
            $slot = $this->availability->lockSlot($workspaceId, $slotId);
            if (!$slot) {
                throw new DomainException('This time slot does not exist in your workspace.');
            }
            if ($slot['status'] === 'available' && $this->availability->hasReservedTime(
                $workspaceId, $slot['available_date'], $slot['start_time'], $slot['end_time']
            )) {
                throw new DomainException('A pending or confirmed booking overlaps this slot. Resolve the booking first.');
            }
            $this->availability->remove($workspaceId, $slotId);
        });
    }
}
