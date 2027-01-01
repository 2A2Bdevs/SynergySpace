<?php
declare(strict_types=1);

// Usage: php tests/workspace-availability-test.php [--database]
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../app/Services/WorkspaceSchedule.php';
require_once __DIR__ . '/../app/Models/WorkspaceAvailability.php';
require_once __DIR__ . '/../app/Models/WorkspaceAmenity.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

function rejects(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException('FAIL: ' . $message);
}

function insertFixture(PDO $db, string $sql, array $values): int
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return (int) $db->lastInsertId();
}

$db = null;
try {
    $today = WorkspaceSchedule::today();
    $date = static fn(int $days): string => $today->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
    expect(WorkspaceSchedule::dates($date(1), '') === [$date(1)], 'single date');
    expect(count(WorkspaceSchedule::dates($date(1), $date(31))) === 31, 'inclusive 31-day range');
    rejects(fn() => WorkspaceSchedule::dates($date(1), $date(32)), 'reject 32 days');
    rejects(fn() => WorkspaceSchedule::dates($date(-1), ''), 'reject past dates');
    rejects(fn() => WorkspaceSchedule::dates($date(2), $date(1)), 'reject reversed dates');
    rejects(fn() => WorkspaceSchedule::dates($date(366), ''), 'reject beyond horizon');
    rejects(fn() => WorkspaceSchedule::date('2026-02-30'), 'reject invalid calendar day');
    expect(WorkspaceSchedule::timeRange('09:00', '10:00') === ['09:00:00', '10:00:00'], 'valid times');
    rejects(fn() => WorkspaceSchedule::timeRange('14:00', '11:00'), 'reject reversed times');
    rejects(fn() => WorkspaceSchedule::timeRange('09:00', '09:00'), 'reject zero duration');
    rejects(fn() => WorkspaceSchedule::timeRange('09:00', '25:00'), 'reject out-of-range times');
    expect(WorkspaceSchedule::window([])['from'] === $date(0), 'bad query defaults to today');
    expect(WorkspaceSchedule::window($date(1))['through'] === $date(31), 'show 31 dates');
    echo "Calendar validation passed.\n";
    if (in_array('--database', $argv, true)) {
        require_once __DIR__ . '/../config/database.php';
        $db = getDatabaseConnection();
        expect((int) $db->query('SELECT @@foreign_key_checks')->fetchColumn() === 1, 'foreign keys enabled');
        $db->beginTransaction();
        $suffix = bin2hex(random_bytes(8));
        $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $user = insertFixture($db, "INSERT INTO users (email, password_hash, account_status) VALUES (?, ?, 'active')", ["availability-$suffix@example.test", $hash]);
        $createWorkspace = "INSERT INTO workspaces (owner_id, title, description, workspace_type, address, city, status) VALUES (?, ?, 'Temporary test', 'desk', 'Test address', 'Test city', 'published')";
        $workspace = insertFixture($db, $createWorkspace, [$user, 'Availability fixture']);
        $other = insertFixture($db, $createWorkspace, [$user, 'Unrelated fixture']);
        $amenity = insertFixture($db, 'INSERT INTO amenities (amenity_name) VALUES (?)', ['Fixture ' . $suffix]);
        $amenities = new WorkspaceAmenity($db);
        $amenities->replace($workspace, [$amenity]);
        expect(count($amenities->forWorkspace($workspace)) === 1, 'amenity linked');
        $amenities->replace($workspace, []);
        expect(count($amenities->forWorkspace($workspace)) === 0, 'amenity unlinked');
        $statement = $db->prepare('SELECT COUNT(*) FROM amenities WHERE amenity_id = ?');
        $statement->execute([$amenity]);
        expect((int) $statement->fetchColumn() === 1, 'catalog preserved');
        $availability = new WorkspaceAvailability($db);
        $availability->add($workspace, $date(1), '09:00:00', '12:00:00', 'available');
        expect($availability->overlaps($workspace, $date(1), '10:00:00', '11:00:00'), 'nested overlap');
        expect($availability->overlaps($workspace, $date(1), '08:00:00', '10:00:00'), 'partial overlap');
        expect(!$availability->overlaps($workspace, $date(1), '12:00:00', '13:00:00'), 'touching boundary');
        expect(!$availability->overlaps($other, $date(1), '10:00:00', '11:00:00'), 'other workspace isolated');
        expect(!$availability->overlaps($workspace, $date(2), '10:00:00', '11:00:00'), 'other date isolated');
        $availability->add($workspace, $date(1), '12:00:00', '13:00:00', 'blocked');
        expect($availability->overlaps($workspace, $date(1), '12:30:00', '14:00:00'), 'blocked overlap');
        $rows = $availability->forDates($workspace, $date(1), $date(1));
        expect(count($rows) === 2 && $rows[0]['status'] === 'available', 'ordered schedule');
        $id = (int) $rows[0]['availability_id'];
        expect($availability->lockSlot($other, $id) === null, 'cannot lock other workspace slot');
        $availability->remove($other, $id);
        expect($availability->lockSlot($workspace, $id) !== null, 'cannot remove other workspace slot');
        insertFixture($db, "INSERT INTO bookings (workspace_id, tenant_id, booking_date, start_time, end_time, booking_status) VALUES (?, ?, ?, '10:00:00', '11:00:00', 'pending')", [$workspace, $user, $date(1)]);
        expect($availability->hasReservedTime($workspace, $date(1), '09:00:00', '12:00:00'), 'pending booking protects slot');
        expect(!$availability->hasReservedTime($workspace, $date(1), '11:00:00', '12:00:00'), 'adjacent booking does not overlap');
        $db->rollBack();
        echo "Database model tests passed; temporary records rolled back.\n";
    }
    exit(0);
} catch (Throwable $exception) {
    if ($db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
