<?php
declare(strict_types=1);
require_once __DIR__ . '/WorkspaceSchedule.php';

/** Pure booking rules: all bookings use the same platform-local time as Phase 5. */
final class BookingRules
{
    public const STATUSES = ['pending','approved','active','completed','rejected','cancelled','expired'];
    public const AUTO_APPROVAL_SECONDS = 1800;
    public const ADVANCE_DAYS = 30;
    public const PAYMENT_SECONDS = 900;

    public static function minimumParty(int $capacity,string $date,DateTimeImmutable $now): int
    {
        $target=WorkspaceSchedule::date($date);
        return $target >= $now->setTime(0,0)->modify('+'.self::ADVANCE_DAYS.' days')
            ? max(1,intdiv($capacity+2,3)) : 1;
    }

    public static function startEpoch(array $row): int
    {
        $time=self::seconds($row['start_time']);
        return WorkspaceSchedule::date($row['booking_date'])
            ->setTime(intdiv($time,3600),intdiv($time%3600,60),$time%60)->getTimestamp();
    }

    public static function cancellationDeadline(array $row): ?int
    {
        $created=(int)($row['created_epoch']??0);
        $start=self::startEpoch($row);
        return $created>0 && $start>$created ? $created+intdiv($start-$created,2) : null;
    }

    public static function tenantCanCancel(array $row,DateTimeImmutable $now): bool
    {
        $deadline=self::cancellationDeadline($row);
        return $deadline!==null && $now->getTimestamp()<$deadline
            && in_array(self::status($row,$now),['pending','approved'],true);
    }

    public static function paymentDeadline(array $row,DateTimeImmutable $now): int
    {
        return min($now->getTimestamp()+self::PAYMENT_SECONDS,self::startEpoch($row));
    }

    public static function awaitingPayment(array $row): bool
    {
        return ($row['payment_choice']??'venue')==='online_demo'
            && $row['booking_status']==='approved' && ($row['payment_status']??'')==='pending';
    }

    public static function paymentExpired(array $row,DateTimeImmutable $now): bool
    {
        return self::awaitingPayment($row)
            && ((int)($row['payment_due_epoch']??0)<=$now->getTimestamp()
                || self::startEpoch($row)<=$now->getTimestamp());
    }

    public static function epochLabel(int $epoch): string
    {
        return (new DateTimeImmutable('@'.$epoch))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('M j, Y · H:i:s');
    }

    public static function autoApprovalDue(array $row, DateTimeImmutable $now): bool
    {
        return $row['booking_status'] === 'pending'
            && isset($row['created_epoch']) && (int)$row['created_epoch'] > 0
            && (int)$row['created_epoch'] + self::AUTO_APPROVAL_SECONDS <= $now->getTimestamp()
            && $row['booking_date'].' '.$row['start_time'] > $now->format('Y-m-d H:i:s');
    }

    public const RESERVED = ['pending','approved','active'];
    public static function now(): DateTimeImmutable { return new DateTimeImmutable('now'); }

    public static function status(array $row, DateTimeImmutable $now): string
    {
        $status = $row['booking_status'];
        if (self::paymentExpired($row,$now)) return 'rejected';
        $clock = $now->format('Y-m-d H:i:s');
        $start = $row['booking_date'] . ' ' . $row['start_time'];
        $end = $row['booking_date'] . ' ' . $row['end_time'];
        if ($status === 'pending' && $start <= $clock) return 'expired';
        if (in_array($status, ['approved','active'], true)) {
            if ($end <= $clock) return 'completed';
            if ($start <= $clock) return 'active';
        }
        return $status;
    }

    public static function futureDate(string $date, DateTimeImmutable $now): void
    {
        $dateValue = WorkspaceSchedule::date($date);
        $today = $now->setTime(0, 0);
        if ($dateValue < $today || $dateValue > $today->modify('+' . WorkspaceSchedule::HORIZON_DAYS . ' days')) {
            throw new InvalidArgumentException('Choose today or a date within the next 365 days.');
        }
    }

    public static function seconds(string $time): int
    {
        if (!preg_match('/\A(?:(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d|24:00:00)\z/', $time)) {
            throw new DomainException('A saved time is invalid. Contact the workspace owner.');
        }
        [$h,$m,$s] = array_map('intval', explode(':', $time));
        return $h * 3600 + $m * 60 + $s;
    }

    public static function time(int $seconds): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($seconds,3600), intdiv($seconds % 3600,60), $seconds % 60);
    }

    /** Sweep disjoint time segments. Adjacent reservations never overlap. */
    public static function segments(array $hours, array $reservations, int $capacity, string $date, DateTimeImmutable $now): array
    {
        $result = [];
        $today = $now->format('Y-m-d');
        if ($date < $today || $capacity < 1) return [];
        $cutoff = $date === $today ? intdiv(self::seconds($now->format('H:i:s')),60)*60+60 : 0;
        $holds = [];
        foreach ($reservations as $row) {
            if ($row['booking_date'] !== $date || !in_array(self::status($row,$now),self::RESERVED,true)) continue;
            $start = self::seconds($row['start_time']);
            $end = self::seconds($row['end_time']);
            $size = (int) $row['party_size'];
            if ($start >= $end || $size < 1) throw new DomainException('A saved booking is invalid.');
            $holds[] = [$start,$end,$size];
        }
        foreach ($hours as $period) {
            // Only selectable whole minutes. Round inward, never extend opening hours.
            $start = max($cutoff, intdiv(self::seconds($period['start_time'])+59,60)*60);
            $end = intdiv(self::seconds($period['end_time']),60)*60;
            if ($start >= $end) continue;
            $events = [$start=>0,$end=>0];
            foreach ($holds as [$a,$b,$size]) {
                $a = max($start,$a); $b = min($end,$b);
                if ($a >= $b) continue;
                $events[$a] = ($events[$a] ?? 0)+$size;
                $events[$b] = ($events[$b] ?? 0)-$size;
            }
            ksort($events,SORT_NUMERIC);
            $used = 0; $previous = $start;
            foreach ($events as $point=>$delta) {
                $point = (int) $point;
                if ($point > $previous) {
                    $free = max(0,$capacity-$used);
                    $last = count($result)-1;
                    if ($last >= 0 && $result[$last]['end_time'] === self::time($previous) && $result[$last]['remaining'] === $free) {
                        $result[$last]['end_time'] = self::time($point);
                    } else {
                        $result[] = ['start_time'=>self::time($previous),'end_time'=>self::time($point),'remaining'=>$free];
                    }
                }
                $used += $delta;
                $previous = $point;
            }
        }
        return $result;
    }

    /** A request must be covered continuously, including every occupancy change. */
    public static function fits(array $segments, string $start, string $end, int $size): bool
    {
        if ($size < 1 || $start >= $end) return false;
        $cursor = $start;
        foreach ($segments as $part) {
            if ($part['end_time'] <= $cursor) continue;
            if ($part['start_time'] > $cursor || $part['remaining'] < $size) return false;
            $cursor = $part['end_time'];
            if ($cursor >= $end) return true;
        }
        return false;
    }

    public static function rateCents(mixed $rate): ?int
    {
        if ($rate === null) return null;
        $rate = (string)$rate;
        if (!preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $rate)) throw new DomainException('The workspace rate is invalid.');
        $parts = explode('.', $rate, 2);
        return (int)$parts[0]*100 + (int)str_pad($parts[1] ?? '',2,'0');
    }

    public static function amount(int $rateCents, int $minutes, int $size, string $type): string
    {
        if ($rateCents < 0 || $minutes < 1 || $minutes > 1440 || $size < 1 || !in_array($type,['hourly','daily'],true)) {
            throw new InvalidArgumentException('Invalid booking price or duration.');
        }
        $factor = $rateCents * ($type === 'daily' ? 60 : $minutes);
        // DECIMAL(10,2) upper bound; check before multiplying by party size.
        if ($factor > 0 && $size > intdiv(9999999999*60+29,$factor)) {
            throw new InvalidArgumentException('The total exceeds the supported amount.');
        }
        $cents = intdiv($factor*$size+30,60);
        return sprintf('%d.%02d',intdiv($cents,100),$cents%100);
    }
}
