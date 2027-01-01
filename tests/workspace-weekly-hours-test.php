<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../app/Services/WorkspaceSchedule.php';
require_once __DIR__ . '/../app/Models/WorkspaceOpeningHours.php';
require_once __DIR__ . '/../app/Models/WorkspaceAvailability.php';

function weeklyCheck(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
}

function period(string $start, string $end): array
{
    return ['start_time' => $start, 'end_time' => $end];
}

function exceptionOn(string $date, string $start, string $end, string $status): array
{
    return ['available_date' => $date, 'status' => $status] + period($start, $end);
}

function insertWeeklyFixture(PDO $db, string $sql, array $values): int
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return (int) $db->lastInsertId();
}

$db = null;
try {
    // January 4, 2027 is a Monday. Pure calculation is independent of today's date.
    $regular = [
        ['day_of_week' => 1, 'effective_from' => '2027-01-04'] + period('09:00:00', '17:00:00'),
        ['day_of_week' => 2, 'effective_from' => '2027-01-04'] + period('10:00:00', '18:00:00')
    ];
    $monday = '2027-01-04';
    $tuesday = '2027-01-05';
    $sunday = '2027-01-10';
    weeklyCheck(WorkspaceSchedule::effectiveHours($monday, $regular, []) === [period('09:00:00', '17:00:00')], 'regular Monday');
    weeklyCheck(WorkspaceSchedule::effectiveHours('2027-01-11', $regular, []) === [period('09:00:00', '17:00:00')], 'repeats the following week');
    weeklyCheck(WorkspaceSchedule::effectiveHours('2026-12-28', $regular, []) === [], 'not open before effective date');
    weeklyCheck(WorkspaceSchedule::effectiveHours($sunday, $regular, []) === [], 'missing weekday is normally closed');
    weeklyCheck(WorkspaceSchedule::effectiveHours($tuesday, $regular, []) === [period('10:00:00', '18:00:00')], 'weekday-specific hours');
    $exception = exceptionOn($monday, '12:00:00', '13:00:00', 'blocked');
    $split = WorkspaceSchedule::effectiveHours($monday, $regular, [$exception]);
    weeklyCheck($split === [period('09:00:00', '12:00:00'), period('13:00:00', '17:00:00')], 'closure splits regular hours');
    weeklyCheck(WorkspaceSchedule::covers($split, '09:00:00', '12:00:00'), 'exact slot covered');
    weeklyCheck(!WorkspaceSchedule::covers($split, '11:00:00', '14:00:00'), 'request must not cross closed interval');
    weeklyCheck(WorkspaceSchedule::effectiveHours('2027-01-11', $regular, [$exception]) === [period('09:00:00', '17:00:00')], 'closure does not repeat');
    $extra = exceptionOn($monday, '16:00:00', '20:00:00', 'available');
    weeklyCheck(WorkspaceSchedule::effectiveHours($monday, $regular, [$extra]) === [period('09:00:00', '20:00:00')], 'overlapping openings merge');
    $adjacent = exceptionOn($monday, '17:00:00', '20:00:00', 'available');
    weeklyCheck(WorkspaceSchedule::effectiveHours($monday, $regular, [$adjacent]) === [period('09:00:00', '20:00:00')], 'touching openings merge');
    weeklyCheck(WorkspaceSchedule::effectiveHours($monday, $regular, [$extra, exceptionOn($monday, '00:00:00', '24:00:00', 'blocked')]) === [], 'full-day closure overrides everything');
    weeklyCheck(WorkspaceSchedule::effectiveHours($sunday, $regular, [exceptionOn($sunday, '10:00:00', '14:00:00', 'available')]) === [period('10:00:00', '14:00:00')], 'special opening on closed day');
    $days = WorkspaceSchedule::effectiveDays(['from' => $monday, 'through' => $tuesday], $regular, [$exception]);
    weeklyCheck(count($days) === 2 && $days[0]['has_exception'] && !$days[1]['has_exception'], 'public effective dated schedule');
    weeklyCheck(WorkspaceSchedule::timeRange('00:00', '24:00') === ['00:00:00', '24:00:00'], 'whole-day endpoint accepted');

    $input = [];
    foreach (WorkspaceSchedule::DAY_NAMES as $day => $name) {
        $input[$day] = ['start' => '09:00', 'end' => '17:00'];
    }
    $input[1]['open'] = '1';
    $input[2]['open'] = '1';
    $input[2]['midnight'] = '1';
    $today = WorkspaceSchedule::today()->format('Y-m-d');
    $rows = WorkspaceSchedule::weeklyRows($input, $today);
    weeklyCheck(count($rows) === 2 && $rows[1]['end_time'] === '24:00:00', 'form stores selected days only, supports midnight');
    try {
        WorkspaceSchedule::weeklyRows([1 => $input[1]], $today);
        throw new RuntimeException('FAIL: incomplete weekly form accepted');
    } catch (InvalidArgumentException) {}
    echo "Weekly calendar and exception rules passed.\n";

    if (in_array('--database', $argv, true)) {
        require_once __DIR__ . '/../config/database.php';
        $db = getDatabaseConnection();
        weeklyCheck((int) $db->query('SELECT @@foreign_key_checks')->fetchColumn() === 1, 'foreign keys enabled');
        $db->beginTransaction();
        $suffix = bin2hex(random_bytes(8));
        $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $owner = insertWeeklyFixture($db, 'INSERT INTO users (email, password_hash) VALUES (?, ?)', ["weekly-$suffix@example.test", $hash]);
        $wSql = "INSERT INTO workspaces (owner_id,title,description,workspace_type,address,city,status) VALUES (?, ?, 'Temporary test', 'desk', 'Test', 'Test', 'published')";
        $workspace = insertWeeklyFixture($db, $wSql, [$owner, 'Weekly fixture']);
        $other = insertWeeklyFixture($db, $wSql, [$owner, 'Other fixture']);
        $model = new WorkspaceOpeningHours($db);
        $model->replace($workspace, $rows);
        $model->replace($other, $rows);
        weeklyCheck(count($model->forWorkspace($workspace)) === 2, 'weekly rows saved');
        $model->replace($workspace, [$rows[0]]);
        weeklyCheck(count($model->forWorkspace($workspace)) === 1 && count($model->forWorkspace($other)) === 2, 'replace scoped to workspace');
        $availability = new WorkspaceAvailability($db);
        $availability->add($workspace, $today, '09:00:00', '17:00:00', 'available');
        weeklyCheck(!$availability->overlaps($workspace, $today, '12:00:00', '13:00:00', 'blocked'), 'opposite exception type allowed');
        $availability->add($workspace, $today, '12:00:00', '13:00:00', 'blocked');
        weeklyCheck($availability->overlaps($workspace, $today, '12:30:00', '13:30:00', 'blocked'), 'same-type overlap detected');
        $availability->add($other, $today, '00:00:00', '24:00:00', 'blocked');
        weeklyCheck($availability->forDates($other, $today, $today)[0]['end_time'] === '24:00:00', '24:00 stored');
        $statement = $db->prepare('DELETE FROM workspaces WHERE workspace_id = ?');
        $statement->execute([$workspace]);
        weeklyCheck($model->forWorkspace($workspace) === [] && $availability->forDates($workspace, $today, $today) === [], 'workspace cascades weekly and exception rows');
        weeklyCheck(count($model->forWorkspace($other)) === 2, 'unrelated weekly rows preserved');
        $db->rollBack();
        echo "Database model tests passed; fixture rows rolled back.\n";
    }
    exit(0);
} catch (Throwable $exception) {
    if ($db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
