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
            || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $end)
            || $start >= $end) {
            throw new InvalidArgumentException('Start time must be earlier than end time on the same date.');
        }
        return [$start . ':00', $end . ':00'];
    }

    public static function window(mixed $from): array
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
        $end = min($start->modify('+30 days'), $latest);
        return [
            'from' => $start->format('Y-m-d'),
            'through' => $end->format('Y-m-d'),
            'today' => $today->format('Y-m-d'),
            'latest' => $latest->format('Y-m-d')
        ];
    }
}
