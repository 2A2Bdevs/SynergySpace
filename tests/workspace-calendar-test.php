<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../app/Helpers/WorkspaceCalendar.php';

function calendarCheck(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
}

try {
    $today = new DateTimeImmutable('2027-01-02');
    $state = WorkspaceCalendar::state([], $today);
    calendarCheck($state['label'] === 'January 2027' && $state['selected'] === '2027-01-02', 'default current month');
    calendarCheck($state['window']['from'] === '2027-01-02' && $state['window']['through'] === '2027-01-31', 'first month clipped to today');
    calendarCheck($state['previous'] === null && $state['next'] === '2027-02-01', 'bounded month navigation');
    calendarCheck(count($state['cells']) % 7 === 0, 'complete calendar rows');
    calendarCheck($state['cells'][0] === null && $state['cells'][4]['date'] === '2027-01-01', 'Monday-first grid');
    calendarCheck($state['cells'][4]['enabled'] === false, 'past day disabled');
    $feb = WorkspaceCalendar::state(['month' => '2','year' => '2027'], $today);
    calendarCheck($feb['label'] === 'February 2027' && $feb['selected'] === '2027-02-01', 'month/year control');
    calendarCheck($feb['window']['through'] === '2027-02-28' && count($feb['cells']) === 28, 'non-leap month');
    $date = WorkspaceCalendar::state(['from' => '2027-02-14'], $today);
    calendarCheck($date['selected'] === '2027-02-14' && $date['window']['from'] === '2027-02-01', 'click selects a date without shifting month');
    $leap = WorkspaceCalendar::state(['month' => '2','year' => '2028'], new DateTimeImmutable('2028-01-02'));
    calendarCheck($leap['window']['through'] === '2028-02-29', 'leap year');
    $last = WorkspaceCalendar::state(['month' => '12','year' => '2028'], $today);
    calendarCheck($last['label'] === 'January 2028' && $last['window']['through'] === '2028-01-02' && $last['next'] === null, 'clip beyond one-year horizon');
    $bad = WorkspaceCalendar::state(['from' => ['bad'], 'month' => '13', 'year' => '2027'], $today);
    calendarCheck($bad['selected'] === '2027-01-02', 'invalid query falls back safely');
    echo "Monthly calendar checks passed.\n";
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
