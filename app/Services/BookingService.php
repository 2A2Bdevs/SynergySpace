<?php
declare(strict_types=1);
require_once __DIR__ . '/../Models/Booking.php';
require_once __DIR__ . '/../Models/WorkspaceAvailability.php';
require_once __DIR__ . '/../Models/WorkspaceOpeningHours.php';
require_once __DIR__ . '/EmailService.php';

final class BookingService
{
    private Booking $bookings;
    private WorkspaceAvailability $availability;
    private WorkspaceOpeningHours $weekly;

    public function __construct(private PDO $db)
    {
        $this->bookings = new Booking($db);
        $this->availability = new WorkspaceAvailability($db);
        $this->weekly = new WorkspaceOpeningHours($db);
    }

    private function workspace(int $id,bool $lock=false): ?array
    {
        $q=$this->db->prepare('SELECT * FROM workspaces WHERE workspace_id=?'.($lock?' FOR UPDATE':''));
        $q->execute([$id]); return $q->fetch()?:null;
    }

    private function user(int $id,bool $lock=false): ?array
    {
        $q=$this->db->prepare('SELECT user_id,account_status,email_verified_at,email_verification_method FROM users WHERE user_id=?'.($lock?' FOR UPDATE':''));
        $q->execute([$id]); return $q->fetch()?:null;
    }

    private static function eligible(?array $user): bool
    {
        if (!$user || $user['account_status']!=='active') return false;
        if (EmailService::verificationAccepted($user)) return true;
        // A trusted local CLI worker may process locally verified development accounts.
        // HTTP requests continue to use the original verification restriction.
        return PHP_SAPI==='cli' && EMAIL_MODE==='local' && defined('DB_HOST')
            && in_array(DB_HOST,['127.0.0.1','localhost','::1'],true)
            && !empty($user['email_verified_at']) && ($user['email_verification_method']??null)==='local';
    }

    public function accepting(array $workspace): bool
    {
        return $workspace['status']==='published' && ($workspace['verification_status']??'pending')==='verified' && self::eligible($this->user((int)$workspace['owner_id']))
            && ($workspace['hourly_rate']!==null || $workspace['daily_rate']!==null);
    }

    /** Public only sees anonymous remaining capacity, not other members' details. */
    public function calendar(array $workspace,array $days,array $window,DateTimeImmutable $now): array
    {
        $rows=$this->bookings->reservations((int)$workspace['workspace_id'],$window['from'],$window['through']);
        $byDate=[];
        foreach ($rows as $row) $byDate[$row['booking_date']][]=$row;
        $accepting=$this->accepting($workspace);
        foreach ($days as &$day) {
            $day['capacity_segments']=BookingRules::segments($day['hours'],$byDate[$day['date']]??[],
                (int)$workspace['capacity'],$day['date'],$now);
            $day['minimum_party']=BookingRules::minimumParty((int)$workspace['capacity'],$day['date'],$now);
            $day['bookable']=$accepting && $this->bookable($workspace,$day['hours'],$day['capacity_segments'],$day['date'],$now);
        }
        unset($day);
        return $days;
    }

    /** Selectable, continuous windows for a party of a particular size. */
    public static function windows(array $segments,int $party=1): array
    {
        $ranges=[];
        foreach ($segments as $part) {
            if ($part['remaining']<$party) continue;
            $n=count($ranges)-1;
            if ($n>=0 && $ranges[$n]['end_time']===$part['start_time']) {
                $ranges[$n]['end_time']=$part['end_time'];
                $ranges[$n]['remaining']=min($ranges[$n]['remaining'],$part['remaining']);
            } else $ranges[]=$part;
        }
        $result=[];
        foreach ($ranges as $range) {
            $a=intdiv(BookingRules::seconds($range['start_time'])+59,60)*60;
            $b=intdiv(BookingRules::seconds($range['end_time']),60)*60;
            if ($a<$b) $result[]=['start_time'=>BookingRules::time($a),'end_time'=>BookingRules::time($b),'remaining'=>$range['remaining']];
        }
        return $result;
    }

    public static function dailyRange(array $hours): ?array
    {
        if (count($hours)!==1 || substr($hours[0]['start_time'],-2)!=='00' || substr($hours[0]['end_time'],-2)!=='00') return null;
        return $hours[0];
    }

    private function bookable(array $workspace,array $hours,array $segments,string $date,DateTimeImmutable $now): bool
    {
        $minimum=BookingRules::minimumParty((int)$workspace['capacity'],$date,$now);
        if ($workspace['hourly_rate']!==null && self::windows($segments,$minimum)) return true;
        $daily=self::dailyRange($hours);
        return $workspace['daily_rate']!==null && $daily!==null
            && BookingRules::fits($segments,$daily['start_time'],$daily['end_time'],$minimum);
    }

    public function day(int $workspaceId,string $date,int $tenantId,DateTimeImmutable $now): array
    {
        BookingRules::futureDate($date,$now);
        $workspace=$this->workspace($workspaceId);
        if (!$workspace || !$this->accepting($workspace) || (int)$workspace['owner_id']===$tenantId) {
            throw new DomainException('This workspace is not accepting booking requests from your account.');
        }
        $hours=WorkspaceSchedule::effectiveHours($date,$this->weekly->forWorkspace($workspaceId),$this->availability->forDates($workspaceId,$date,$date));
        $segments=BookingRules::segments($hours,$this->bookings->reservations($workspaceId,$date,$date),
            (int)$workspace['capacity'],$date,$now);
        $minimum=BookingRules::minimumParty((int)$workspace['capacity'],$date,$now);
        return ['workspace'=>$workspace,'hours'=>$hours,'segments'=>$segments,'date'=>$date,'minimum_party'=>$minimum,
            'windows'=>self::windows($segments,$minimum),'daily'=>self::dailyRange($hours),
            'bookable'=>$this->bookable($workspace,$hours,$segments,$date,$now)];
    }

    private function notes(string $notes): string
    {
        $notes=trim($notes);
        if (!preg_match('//u',$notes) || preg_match_all('/./us',$notes)>500) throw new InvalidArgumentException('Use at most 500 characters for notes.');
        return $notes;
    }

    private function calculate(array $workspace,int $tenantId,string $date,string $type,string $start,string $end,
        int $party,DateTimeImmutable $now,bool $lock,?int $exclude=null): array
    {
        BookingRules::futureDate($date,$now);
        if (!in_array($type,['hourly','daily'],true)) throw new InvalidArgumentException('Choose an available rate.');
        if ($party<1 || $party>(int)$workspace['capacity']) throw new InvalidArgumentException('Choose a group size within the workspace capacity.');
        $minimum=BookingRules::minimumParty((int)$workspace['capacity'],$date,$now);
        if ($party<$minimum) throw new DomainException('Reservations 30 or more days ahead require at least '.$minimum.' people (one third of capacity, rounded up). Choose more people or a nearer date.');
        $id=(int)$workspace['workspace_id'];
        $rate=BookingRules::rateCents($workspace[$type.'_rate']);
        if ($rate===null) throw new DomainException('This rate is not offered.');
        $hours=WorkspaceSchedule::effectiveHours($date,$this->weekly->forWorkspace($id),$this->availability->forDates($id,$date,$date));
        if ($type==='daily') {
            $daily=self::dailyRange($hours);
            if (!$daily) throw new DomainException('A day booking requires one uninterrupted opening period. Try hourly booking.');
            $start=$daily['start_time']; $end=$daily['end_time'];
        } else [$start,$end]=WorkspaceSchedule::timeRange($start,$end);

        if ($date.' '.$start <= $now->format('Y-m-d H:i:s')) throw new DomainException('Choose a start time in the future.');
        if (!WorkspaceSchedule::covers($hours,$start,$end)) throw new DomainException('The chosen period is outside the scheduled hours or crosses a closure.');
        $rows=array_values(array_filter($this->bookings->reservations($id,$date,$date,$lock),
            static fn(array $r): bool => (int)$r['booking_id']!==$exclude));
        $segments=BookingRules::segments($hours,$rows,(int)$workspace['capacity'],$date,$now);
        if (!BookingRules::fits($segments,$start,$end,$party)) throw new DomainException('Not enough places remain for this entire period. Choose another time or a smaller group.');
        foreach ($this->bookings->tenantReservations($tenantId,$date,$lock) as $r) {
            if ((int)$r['booking_id']!==$exclude && in_array(BookingRules::status($r,$now),BookingRules::RESERVED,true)
                && $r['start_time']<$end && $r['end_time']>$start) {
                throw new DomainException('You already have a pending or confirmed booking that overlaps this time.');
            }
        }
        $minutes=intdiv(BookingRules::seconds($end)-BookingRules::seconds($start),60);
        return ['date'=>$date,'start'=>$start,'end'=>$end,'type'=>$type,'party'=>$party,'minutes'=>$minutes,
            'rate_cents'=>$rate,'amount'=>BookingRules::amount($rate,$minutes,$party,$type)];
    }

    private function validatePaymentChoice(string $choice): void
    {
        if ($choice==='venue') return;
        if ($choice!=='online_demo' || !EmailService::isLocalTesting()) {
            throw new DomainException('Online demo payment is available only on the local development site.');
        }
    }

    public function quote(int $tenantId,int $workspaceId,string $date,string $type,string $start,string $end,int $party,string $notes,string $paymentChoice='venue'): array
    {
        $this->validatePaymentChoice($paymentChoice);
        $workspace=$this->workspace($workspaceId);
        if (!$workspace || !$this->accepting($workspace) || (int)$workspace['owner_id']===$tenantId) throw new DomainException('This listing is not accepting your booking request.');
        return $this->calculate($workspace,$tenantId,$date,$type,$start,$end,$party,BookingRules::now(),false)+['notes'=>$this->notes($notes),'payment_choice'=>$paymentChoice];
    }

    /** Lock participants in ID order, then the workspace. Same workspace row lock as Phase 5. */
    private function transaction(int $actor,int $workspaceId,array $participants,callable $operation): mixed
    {
        $ids=array_values(array_unique(array_merge([$actor],$participants))); sort($ids,SORT_NUMERIC);
        $this->db->beginTransaction();
        try {
            $users=[];
            foreach ($ids as $id) $users[$id]=$this->user($id,true);
            if (!self::eligible($users[$actor])) throw new DomainException('Log in with an active, verified account.');
            $workspace=$this->workspace($workspaceId,true);
            if (!$workspace) throw new DomainException('Workspace no longer exists.');
            $result=$operation($workspace,$users,BookingRules::now());
            $this->db->commit(); return $result;
        } catch(Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function create(int $tenantId,int $workspaceId,string $date,string $type,string $start,string $end,int $party,string $notes,string $expected,string $paymentChoice='venue'): int
    {
        $this->validatePaymentChoice($paymentChoice);
        $initial=$this->workspace($workspaceId);
        if (!$initial) throw new DomainException('Workspace not found.');
        $ownerId=(int)$initial['owner_id'];
        if ($ownerId===$tenantId) throw new DomainException('You cannot book your own workspace.');
        $notes=$this->notes($notes);
        return $this->transaction($tenantId,$workspaceId,[$ownerId],function(array $workspace,array $users,DateTimeImmutable $now) use ($ownerId,$tenantId,$workspaceId,$date,$type,$start,$end,$party,$notes,$expected,$paymentChoice): int {
            if ((int)$workspace['owner_id']!==$ownerId || ($workspace['status']!=='published' || ($workspace['verification_status']??'pending')!=='verified') || !self::eligible($users[$ownerId]??null)) throw new DomainException('The workspace is no longer accepting requests.');
            $quote=$this->calculate($workspace,$tenantId,$date,$type,$start,$end,$party,$now,true);
            if ($quote['amount']!==$expected || substr($quote['start'],0,5)!==$start || substr($quote['end'],0,5)!==$end) {
                throw new DomainException('The rate or opening hours changed. Review the new booking details before confirming.');
            }
            return $this->bookings->insert($tenantId,$workspaceId,$quote,$notes,$paymentChoice);
        });
    }

    public function change(int $actor,int $bookingId,bool $asOwner,string $action,bool $automatic=false): void
    {
        if ($automatic && (!$asOwner || $action!=='approve')) throw new InvalidArgumentException('Invalid automatic action.');
        if (!in_array($action,['approve','reject','cancel','pay_demo'],true)) throw new InvalidArgumentException('Unknown booking action.');
        $initial=$this->bookings->find($bookingId);
        if (!$initial) throw new DomainException('Booking not found or access denied.');
        $workspaceId=(int)$initial['workspace_id']; $tenantId=(int)$initial['tenant_id'];
        $initialWorkspace=$this->workspace($workspaceId);
        if (!$initialWorkspace || ($asOwner?(int)$initialWorkspace['owner_id']!==$actor:$tenantId!==$actor)) throw new DomainException('Booking not found or access denied.');
        $ownerId=(int)$initialWorkspace['owner_id'];
        $this->transaction($actor,$workspaceId,[$tenantId,$ownerId],function(array $workspace,array $users,DateTimeImmutable $now) use ($actor,$bookingId,$workspaceId,$tenantId,$ownerId,$asOwner,$action,$automatic): void {
            $row=$this->bookings->find($bookingId,true);
            if (!$row || (int)$row['workspace_id']!==$workspaceId || (int)$row['tenant_id']!==$tenantId
                || (int)$workspace['owner_id']!==$ownerId || ($asOwner?$ownerId!==$actor:$tenantId!==$actor)) throw new DomainException('Booking not found or access denied.');
            $status=BookingRules::status($row,$now);
            if ($automatic && !BookingRules::autoApprovalDue($row,$now)) throw new DomainException('Request is not eligible for automatic approval yet.');
            if ($action==='pay_demo') {
                $this->validatePaymentChoice('online_demo');
                if ($asOwner || $status!=='approved' || !BookingRules::awaitingPayment($row)
                    || BookingRules::paymentExpired($row,$now) || ($workspace['status']!=='published' || ($workspace['verification_status']??'pending')!=='verified')
                    || !self::eligible($users[$ownerId]??null)) throw new DomainException('This demo payment is unavailable or its deadline has passed.');
                $this->bookings->demoPaid($row,$now);
                return;
            }
            if ($action==='cancel' && !$asOwner && !BookingRules::tenantCanCancel($row,$now)) {
                throw new DomainException('The tenant cancellation deadline has passed. Contact the owner for assistance.');
            }
            if ($action==='cancel' && in_array($status,['pending','approved'],true)
                && (!$asOwner || $status==='approved') && $row['payment_choice']==='online_demo') {
                $this->bookings->cancelDemo($row);
                return;
            }
            if ($row['payment_status']!=='unpaid') throw new DomainException('This booking has a payment record/status that must be resolved before changing it.');
            // Explicit future-state transitions only. Past pending requests read as expired.
            if ($action==='cancel' && in_array($status,['pending','approved'],true) && (!$asOwner || $status==='approved')) {
                $next='cancelled';
            } elseif ($asOwner && $status==='pending' && $action==='reject') {
                $next='rejected';
            } elseif ($asOwner && $status==='pending' && $action==='approve') {
                if ($tenantId===$ownerId || ($workspace['status']!=='published' || ($workspace['verification_status']??'pending')!=='verified') || !self::eligible($users[$tenantId]??null)) throw new DomainException('The tenant or workspace is no longer eligible.');
                // The stored price is fixed at request time. Revalidate time/capacity independently of current price.
                $hours=WorkspaceSchedule::effectiveHours($row['booking_date'],$this->weekly->forWorkspace($workspaceId),
                    $this->availability->forDates($workspaceId,$row['booking_date'],$row['booking_date']));
                $others=array_values(array_filter($this->bookings->reservations($workspaceId,$row['booking_date'],$row['booking_date'],true),
                    static fn(array $r): bool => (int)$r['booking_id']!==$bookingId));
                $segments=BookingRules::segments($hours,$others,(int)$workspace['capacity'],$row['booking_date'],$now);
                if (!WorkspaceSchedule::covers($hours,$row['start_time'],$row['end_time'])
                    || !BookingRules::fits($segments,$row['start_time'],$row['end_time'],(int)$row['party_size'])) throw new DomainException('These hours or places are no longer available. Reject this request.');
                foreach ($this->bookings->tenantReservations($tenantId,$row['booking_date'],true) as $other) {
                    if ((int)$other['booking_id']!==$bookingId && in_array(BookingRules::status($other,$now),BookingRules::RESERVED,true)
                        && $other['start_time']<$row['end_time'] && $other['end_time']>$row['start_time']) {
                        throw new DomainException('The tenant has another overlapping booking. Reject this request.');
                    }
                }
                $deadline=$row['payment_choice']==='online_demo'?BookingRules::paymentDeadline($row,$now):null;
                $this->bookings->approve($row,$deadline);
                return;
            } else throw new DomainException('This action is no longer available for the booking.');
            $this->bookings->setStatus($bookingId,$row['booking_status'],$next);
        });
    }

    /** Approve eligible pending requests through the same locked path as manual approval.
     * Invalid or concurrently changed requests remain untouched; retry on a later run. */
    public function autoApproveDue(?int $memberId=null): array
    {
        $counts=['payment_rejected'=>$this->bookings->expirePayments(BookingRules::now(),$memberId),'auto_approved'=>0,'auto_skipped'=>0];
        foreach ($this->bookings->dueRequests(BookingRules::now(),$memberId) as $candidate) {
            try {
                $this->change((int)$candidate['owner_id'],(int)$candidate['booking_id'],true,'approve',true);
                $counts['auto_approved']++;
            } catch (DomainException $e) {
                $counts['auto_skipped']++;
            } catch (Throwable $e) {
                $counts['auto_skipped']++;
                error_log('Automatic booking approval failed: '.get_class($e));
            }
        }
        return $counts;
    }

    public function listing(int $userId,bool $owner,string $filter,int $workspace,int $page): array
    {
        return $this->bookings->list($userId,$owner,$filter,$workspace,$page,BookingRules::now());
    }
}
