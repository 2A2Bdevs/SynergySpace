<?php
declare(strict_types=1);

// Calendar rules independent of the database; reusable by the Phase 6 booking service.
class WorkspaceSchedule
{
    public const MAX_RANGE_DAYS = 31;
    public const HORIZON_DAYS = 365;

    public static function date(string $value): DateTimeImmutable
    {
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            throw new InvalidArgumentException('Choose a valid date.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Choose a valid date.');
        }
        return $date;
    }

    public static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today');
    }

    public static function dates(string $startDate, string $endDate): array
    {
        $start = self::date($startDate);
        $end = self::date($endDate === '' ? $startDate : $endDate);
        $today = self::today();
        if ($start < $today || $end > $today->modify('+' . self::HORIZON_DAYS . ' days') || $end < $start) {
            throw new InvalidArgumentException('Choose today or future dates within the next 365 days, in order.');
        }
        if ($start->diff($end)->days >= self::MAX_RANGE_DAYS) {
            throw new InvalidArgumentException('Add at most 31 dates at once.');
        }
        $dates = [];
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            $dates[] = $date->format('Y-m-d');
        }
        return $dates;
    }

    public static function timeRange(string $start, string $end): array
    {
        if (!preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $start)
            || !preg_match('/\A(?:(?:[01]\d|2[0-3]):[0-5]\d|24:00)\z/', $end)
            || $start >= $end) {
            throw new InvalidArgumentException('Start time must be earlier than end time on the same date.');
        }
        return [$start . ':00', $end . ':00'];
    }

    public static function window(mixed $from, int $days = 31): array
    {
        $today = self::today();
        $latest = $today->modify('+' . self::HORIZON_DAYS . ' days');
        try {
            $start = is_string($from) ? self::date($from) : $today;
        } catch (InvalidArgumentException) {
            $start = $today;
        }
        if ($start < $today || $start > $latest) {
            $start = $today;
        }
        $days = max(1, min(self::MAX_RANGE_DAYS, $days));
        $end = min($start->modify('+' . ($days - 1) . ' days'), $latest);
        return [
            'from' => $start->format('Y-m-d'),
            'through' => $end->format('Y-m-d'),
            'today' => $today->format('Y-m-d'),
            'latest' => $latest->format('Y-m-d')
        ];
    }
    // 1=Monday through 7=Sunday. A missing weekday is normally closed.
    public const DAY_NAMES = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday',
        4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    public static function weeklyRows(mixed $input, string $effectiveFrom): array
    {
        // Reuse date validation for the first effective date.
        self::dates($effectiveFrom, '');
        if (!is_array($input) || count($input) !== 7) {
            throw new InvalidArgumentException('Submit all seven weekday settings.');
        }
        $rows = [];
        foreach (self::DAY_NAMES as $day => $name) {
            $row = $input[$day] ?? null;
            if (!is_array($row) || !is_string($row['start'] ?? null) || !is_string($row['end'] ?? null)
                || (isset($row['open']) && $row['open'] !== '1')) {
                throw new InvalidArgumentException('Invalid hours for ' . $name . '.');
            }
            if (!isset($row['open'])) {
                continue;
            }
            // A separate switch avoids putting a non-HTML time value (24:00) in a time input.
            $end = ($row['midnight'] ?? null) === '1' ? '24:00' : $row['end'];
            if (isset($row['midnight']) && $row['midnight'] !== '1') {
                throw new InvalidArgumentException('Invalid closing time for ' . $name . '.');
            }
            [$start, $end] = self::timeRange($row['start'], $end);
            $rows[] = ['day_of_week' => $day, 'effective_from' => $effectiveFrom,
                'start_time' => $start, 'end_time' => $end];
        }
        return $rows;
    }

    private static function validInterval(array $row): array
    {
        $start = $row['start_time'] ?? '';
        $end = $row['end_time'] ?? '';
        if (!is_string($start) || !is_string($end)
            || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d\z/', $start)
            || !preg_match('/\A(?:(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d|24:00:00)\z/', $end)
            || $start >= $end) {
            throw new DomainException('A saved time period is invalid. Review the schedule.');
        }
        return ['start_time' => $start, 'end_time' => $end];
    }

    private static function merge(array $intervals): array
    {
        usort($intervals, static fn(array $a, array $b): int =>
            [$a['start_time'], $a['end_time']] <=> [$b['start_time'], $b['end_time']]);
        $merged = [];
        foreach ($intervals as $interval) {
            $last = count($merged) - 1;
            if ($last >= 0 && $interval['start_time'] <= $merged[$last]['end_time']) {
                $merged[$last]['end_time'] = max($merged[$last]['end_time'], $interval['end_time']);
            } else {
                $merged[] = $interval;
            }
        }
        return $merged;
    }

    // Actual scheduled intervals = union(regular hours, special openings) minus closures.
    // Half-open intervals [start,end) allow touching boundaries and midnight as an end.
    public static function effectiveHours(string $date, array $weekly, array $exceptions): array
    {
        $day = (int) self::date($date)->format('N');
        $open = [];
        $blocked = [];
        foreach ($weekly as $row) {
            if ((int) $row['day_of_week'] === $day && $row['effective_from'] <= $date) {
                $open[] = self::validInterval($row);
            }
        }
        foreach ($exceptions as $row) {
            if ($row['available_date'] !== $date) {
                continue;
            }
            $interval = self::validInterval($row);
            if ($row['status'] === 'available') {
                $open[] = $interval;
            } elseif ($row['status'] === 'blocked') {
                $blocked[] = $interval;
            } else {
                throw new DomainException('An exception has an invalid status.');
            }
        }
        $open = self::merge($open);
        foreach (self::merge($blocked) as $block) {
            $remaining = [];
            foreach ($open as $interval) {
                if ($block['end_time'] <= $interval['start_time'] || $block['start_time'] >= $interval['end_time']) {
                    $remaining[] = $interval;
                    continue;
                }
                if ($interval['start_time'] < $block['start_time']) {
                    $remaining[] = ['start_time' => $interval['start_time'], 'end_time' => $block['start_time']];
                }
                if ($block['end_time'] < $interval['end_time']) {
                    $remaining[] = ['start_time' => $block['end_time'], 'end_time' => $interval['end_time']];
                }
            }
            $open = $remaining;
        }
        return $open;
    }

    // Booking phase can reuse this before checking capacity.
    public static function covers(array $hours, string $start, string $end): bool
    {
        $request = self::validInterval(['start_time' => $start, 'end_time' => $end]);
        foreach ($hours as $interval) {
            if ($interval['start_time'] <= $request['start_time'] && $interval['end_time'] >= $request['end_time']) {
                return true;
            }
        }
        return false;
    }

    public static function effectiveDays(array $window, array $weekly, array $exceptions): array
    {
        $end = self::date($window['through']);
        $days = [];
        for ($date = self::date($window['from']); $date <= $end; $date = $date->modify('+1 day')) {
            $value = $date->format('Y-m-d');
            $days[] = [
                'date' => $value, 'weekday' => $date->format('l'),
                'hours' => self::effectiveHours($value, $weekly, $exceptions),
                'has_exception' => in_array($value, array_column($exceptions, 'available_date'), true)
            ];
        }
        return $days;
    }

}
