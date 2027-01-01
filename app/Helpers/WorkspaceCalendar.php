<?php
declare(strict_types=1);

require_once __DIR__ . '/../Services/WorkspaceSchedule.php';

/** Month navigation is presentation only; WorkspaceSchedule still resolves opening hours. */
class WorkspaceCalendar
{
    public static function state(array $query, ?DateTimeImmutable $today = null): array
    {
        $today = ($today ?? WorkspaceSchedule::today())->setTime(0, 0);
        $latest = $today->modify('+' . WorkspaceSchedule::HORIZON_DAYS . ' days');
        $selected = $today;
        if (is_string($query['from'] ?? null)) {
            try {
                $candidate = WorkspaceSchedule::date($query['from']);
                $selected = max($today, min($candidate, $latest));
            } catch (InvalidArgumentException) {}
        }

        // Query values from the month and year controls.
        $month = $query['month'] ?? null;
        $year = $query['year'] ?? null;
        if (is_string($month) && is_string($year) && preg_match('/\A\d{1,2}\z/', $month)
            && preg_match('/\A\d{4}\z/', $year) && (int) $month >= 1 && (int) $month <= 12) {
            $target = $today->setDate((int) $year, (int) $month, 1);
            $target = max($today->modify('first day of this month'), min($target, $latest->modify('first day of this month')));
            if ($selected->format('Y-m') !== $target->format('Y-m')) {
                $selected = max($target, $today);
            }
        }

        $first = $selected->modify('first day of this month');
        $last = $selected->modify('last day of this month');
        $from = max($today, $first);
        $through = min($latest, $last);
        $previous = $first->modify('-1 month');
        $next = $first->modify('+1 month');

        $cells = array_fill(0, (int) $first->format('N') - 1, null);
        for ($date = $first; $date <= $last; $date = $date->modify('+1 day')) {
            $cells[] = [
                'date' => $date->format('Y-m-d'),
                'day' => (int) $date->format('j'),
                'label' => $date->format('l, F j, Y'),
                'enabled' => $date >= $today && $date <= $latest
            ];
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }

        return [
            'selected' => $selected->format('Y-m-d'),
            'selected_label' => $selected->format('l, F j, Y'),
            'month' => (int) $first->format('n'),
            'year' => (int) $first->format('Y'),
            'label' => $first->format('F Y'),
            'year_min' => (int) $today->format('Y'),
            'year_max' => (int) $latest->format('Y'),
            'previous' => $previous->modify('last day of this month') >= $today ? max($previous, $today)->format('Y-m-d') : null,
            'next' => $next <= $latest ? $next->format('Y-m-d') : null,
            'cells' => $cells,
            'window' => [
                'from' => $from->format('Y-m-d'),
                'through' => $through->format('Y-m-d'),
                'today' => $today->format('Y-m-d'),
                'latest' => $latest->format('Y-m-d')
            ]
        ];
    }
}
