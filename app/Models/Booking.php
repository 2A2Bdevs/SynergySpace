<?php
declare(strict_types=1);
require_once __DIR__ . '/../Services/BookingRules.php';

final class Booking
{
    public function __construct(private PDO $db) {}

    public function reservations(int $workspaceId, string $from, string $through, bool $lock = false): array
    {
        $q=$this->db->prepare("SELECT booking_id,tenant_id,booking_date,start_time,end_time,party_size,booking_status,payment_choice,payment_status,payment_due_epoch
            FROM bookings WHERE workspace_id=? AND booking_date BETWEEN ? AND ?
            AND booking_status IN ('pending','approved','active') ORDER BY booking_date,start_time,booking_id"
            . ($lock?' FOR UPDATE':''));
        $q->execute([$workspaceId,$from,$through]);
        return $q->fetchAll();
    }

    public function tenantReservations(int $tenantId, string $date, bool $lock): array
    {
        $q=$this->db->prepare("SELECT booking_id,booking_date,start_time,end_time,booking_status,payment_choice,payment_status,payment_due_epoch FROM bookings
            WHERE tenant_id=? AND booking_date=? AND booking_status IN ('pending','approved','active')"
            . ($lock?' FOR UPDATE':''));
        $q->execute([$tenantId,$date]);
        return $q->fetchAll();
    }

    public function find(int $id,bool $lock=false): ?array
    {
        $q=$this->db->prepare('SELECT *, UNIX_TIMESTAMP(created_at) AS created_epoch FROM bookings WHERE booking_id=?'.($lock?' FOR UPDATE':''));
        $q->execute([$id]);
        return $q->fetch()?:null;
    }

    public function insert(int $tenantId,int $workspaceId,array $quote,string $notes,string $paymentChoice='venue'): int
    {
        $q=$this->db->prepare("INSERT INTO bookings (workspace_id,tenant_id,booking_date,start_time,end_time,
            party_size,booking_rate_type,total_amount,booking_status,payment_status,notes,payment_choice)
            VALUES (?,?,?,?,?,?,?,?,'pending','unpaid',?,?)");
        $q->execute([$workspaceId,$tenantId,$quote['date'],$quote['start'],$quote['end'],$quote['party'],
            $quote['type'],$quote['amount'],$notes!==''?$notes:null,$paymentChoice]);
        return (int)$this->db->lastInsertId();
    }

    public function setStatus(int $id,string $old,string $new): void
    {
        $q=$this->db->prepare('UPDATE bookings SET booking_status=? WHERE booking_id=? AND booking_status=?');
        $q->execute([$new,$id,$old]);
        if ($q->rowCount()!==1) throw new DomainException('Booking status changed. Refresh and try again.');
    }

    /** Use a single PHP clock for SQL and PHP status calculations, including 24:00:00. */
    private static function statusSql(): string
    {
        return "CASE
            WHEN b.booking_status='approved' AND b.payment_choice='online_demo' AND b.payment_status='pending'
              AND (COALESCE(b.payment_due_epoch,0)<=? OR CONCAT(b.booking_date,' ',b.start_time)<=?) THEN 'rejected'
            WHEN b.booking_status='pending' AND CONCAT(b.booking_date,' ',b.start_time)<=? THEN 'expired'
            WHEN b.booking_status IN ('approved','active') AND CONCAT(b.booking_date,' ',b.end_time)<=? THEN 'completed'
            WHEN b.booking_status IN ('approved','active') AND CONCAT(b.booking_date,' ',b.start_time)<=? THEN 'active'
            ELSE b.booking_status END";
    }

    public function statusCounts(DateTimeImmutable $now): array
    {
        $clock=$now->format('Y-m-d H:i:s');
        $q=$this->db->prepare('SELECT '.self::statusSql().' AS label,COUNT(*) AS total FROM bookings b GROUP BY label ORDER BY label');
        $q->execute([$now->getTimestamp(),$clock,$clock,$clock,$clock]);
        return $q->fetchAll();
    }

    /** Only this user's bookings or requests for their own listings; paginated. */
    public function list(int $userId,bool $owner,string $filter,int $workspace,int $page,DateTimeImmutable $now): array
    {
        $clock=$now->format('Y-m-d H:i:s');
        $where=$owner?'w.owner_id=?':'b.tenant_id=?';
        $params=[$now->getTimestamp(),$clock,$clock,$clock,$clock,$userId];
        if ($owner && $workspace>0) { $where.=' AND w.workspace_id=?'; $params[]=$workspace; }
        $inner="SELECT b.*,UNIX_TIMESTAMP(b.created_at) AS created_epoch,w.title,w.city,w.owner_id,p.full_name AS tenant_name,op.full_name AS owner_name,"
            .self::statusSql()." AS display_status FROM bookings b
            JOIN workspaces w ON w.workspace_id=b.workspace_id
            LEFT JOIN user_profiles p ON p.user_id=b.tenant_id
            LEFT JOIN user_profiles op ON op.user_id=w.owner_id WHERE ".$where;
        $q=$this->db->prepare("SELECT display_status,COUNT(*) AS total FROM ($inner) visible GROUP BY display_status");
        $q->execute($params);
        $counts=array_column($q->fetchAll(),'total','display_status');
        $total=array_sum($counts);
        $filtered=$filter==='all'?$total:(int)($counts[$filter]??0);
        $pages=max(1,(int)ceil($filtered/15));
        $page=min(max(1,$page),$pages);
        $sql="SELECT * FROM ($inner) visible";
        if ($filter!=='all') { $sql.=' WHERE display_status=?'; $params[]=$filter; }
        $sql.=" ORDER BY CASE WHEN display_status='pending' THEN 0 WHEN display_status IN ('approved','active') THEN 1 ELSE 2 END,
            booking_date DESC,start_time DESC,booking_id DESC LIMIT 15 OFFSET ".(($page-1)*15);
        $q=$this->db->prepare($sql); $q->execute($params);
        return ['rows'=>$q->fetchAll(),'counts'=>$counts,'total'=>$total,'filtered'=>$filtered,'page'=>$page,'pages'=>$pages];
    }

    /** Candidates only. Approval itself is rechecked while holding transaction locks. */
    public function dueRequests(DateTimeImmutable $now, ?int $memberId=null): array
    {
        $sql="SELECT b.booking_id,w.owner_id FROM bookings b JOIN workspaces w ON w.workspace_id=b.workspace_id
            WHERE b.booking_status='pending' AND b.payment_status='unpaid'
            AND UNIX_TIMESTAMP(b.created_at)<=? AND CONCAT(b.booking_date,' ',b.start_time)>?";
        $params=[$now->getTimestamp()-BookingRules::AUTO_APPROVAL_SECONDS,$now->format('Y-m-d H:i:s')];
        if ($memberId!==null) {
            $sql.=" AND (w.owner_id=? OR b.tenant_id=?)";
            $params[]=$memberId; $params[]=$memberId;
        }
        $q=$this->db->prepare($sql." ORDER BY b.created_at,b.booking_id");
        $q->execute($params);
        return $q->fetchAll();
    }

    public function pendingByWorkspace(int $ownerId,DateTimeImmutable $now): array
    {
        $q=$this->db->prepare("SELECT b.workspace_id,COUNT(*) AS total FROM bookings b
            JOIN workspaces w ON w.workspace_id=b.workspace_id
            WHERE w.owner_id=? AND b.booking_status='pending' AND CONCAT(b.booking_date,' ',b.start_time)>?
            GROUP BY b.workspace_id");
        $q->execute([$ownerId,$now->format('Y-m-d H:i:s')]);
        return array_map('intval',array_column($q->fetchAll(),'total','workspace_id'));
    }

    /** Approval changes payment state atomically while the service holds locks. */
    public function approve(array $row,?int $deadline): void
    {
        $q=$this->db->prepare("UPDATE bookings SET booking_status='approved',payment_status=?,payment_due_epoch=?
            WHERE booking_id=? AND booking_status='pending' AND payment_status='unpaid'");
        $q->execute([$deadline===null?'unpaid':'pending',$deadline,(int)$row['booking_id']]);
        if ($q->rowCount()!==1) throw new DomainException('Booking changed. Refresh and try again.');
    }

    public function expirePayments(DateTimeImmutable $now,?int $memberId=null): int
    {
        $sql="UPDATE bookings b JOIN workspaces w ON w.workspace_id=b.workspace_id
            SET b.booking_status='rejected',b.payment_status='failed'
            WHERE b.booking_status='approved' AND b.payment_choice='online_demo' AND b.payment_status='pending'
            AND (COALESCE(b.payment_due_epoch,0)<=? OR CONCAT(b.booking_date,' ',b.start_time)<=?)";
        $params=[$now->getTimestamp(),$now->format('Y-m-d H:i:s')];
        if ($memberId!==null) { $sql.=" AND (w.owner_id=? OR b.tenant_id=?)"; $params[]=$memberId; $params[]=$memberId; }
        $q=$this->db->prepare($sql); $q->execute($params); return $q->rowCount();
    }

    /** Called under booking/workspace locks. Only local demo payments use this path. */
    public function demoPaid(array $row,DateTimeImmutable $now): void
    {
        $q=$this->db->prepare("UPDATE bookings SET payment_status='paid'
            WHERE booking_id=? AND booking_status='approved' AND payment_choice='online_demo'
            AND payment_status='pending' AND payment_due_epoch>?");
        $q->execute([(int)$row['booking_id'],$now->getTimestamp()]);
        if ($q->rowCount()!==1) throw new DomainException('Payment window has closed or this booking changed.');
        $q=$this->db->prepare("INSERT INTO payments (booking_id,payment_method,amount,payment_status,transaction_reference,paid_at)
            VALUES (?,'online',?,'paid',?,?)");
        $q->execute([(int)$row['booking_id'],$row['total_amount'],'DEMO-'.bin2hex(random_bytes(16)),$now->format('Y-m-d H:i:s')]);
    }

    public function cancelDemo(array $row): void
    {
        $id=(int)$row['booking_id'];
        $paid=$row['payment_status']==='paid';
        if ($paid) {
            $q=$this->db->prepare("UPDATE payments SET payment_status='refunded'
                WHERE booking_id=? AND payment_status='paid' AND transaction_reference LIKE 'DEMO-%'");
            $q->execute([$id]);
            if ($q->rowCount()!==1) throw new DomainException('Demo payment record could not be reconciled. Contact support.');
        }
        $q=$this->db->prepare("UPDATE bookings SET booking_status='cancelled',payment_status=?
            WHERE booking_id=? AND booking_status=? AND payment_status=?");
        $q->execute([$paid?'refunded':'unpaid',$id,$row['booking_status'],$row['payment_status']]);
        if ($q->rowCount()!==1) throw new DomainException('Booking changed. Refresh and try again.');
    }

    /** Optional scheduled CLI maintenance; conditional updates are idempotent. */
    public function refresh(DateTimeImmutable $now): array
    {
        $clock=$now->format('Y-m-d H:i:s');
        $counts=[];
        foreach ([
          'expired'=>["booking_status='pending'",'start_time'],
          'completed'=>["booking_status IN ('approved','active') AND (payment_choice<>'online_demo' OR payment_status='paid')",'end_time'],
          'active'=>["booking_status='approved' AND (payment_choice<>'online_demo' OR payment_status='paid')",'start_time']
        ] as $status=>[$where,$column]) {
            $q=$this->db->prepare("UPDATE bookings SET booking_status=? WHERE $where AND CONCAT(booking_date,' ',$column)<=?");
            $q->execute([$status,$clock]);
            $counts[$status]=$q->rowCount();
        }
        return $counts;
    }
}
