<?php
declare(strict_types=1);
require_once __DIR__ . '/../Services/BookingRules.php';

final class Booking
{
    public function __construct(private PDO $db) {}

    public function reservations(int $workspaceId, string $from, string $through, bool $lock = false): array
    {
        $q=$this->db->prepare("SELECT booking_id,tenant_id,booking_date,start_time,end_time,party_size,booking_status
            FROM bookings WHERE workspace_id=? AND booking_date BETWEEN ? AND ?
            AND booking_status IN ('pending','approved','active') ORDER BY booking_date,start_time,booking_id"
            . ($lock?' FOR UPDATE':''));
        $q->execute([$workspaceId,$from,$through]);
        return $q->fetchAll();
    }

    public function tenantReservations(int $tenantId, string $date, bool $lock): array
    {
        $q=$this->db->prepare("SELECT booking_id,booking_date,start_time,end_time,booking_status FROM bookings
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

    public function insert(int $tenantId,int $workspaceId,array $quote,string $notes): int
    {
        $q=$this->db->prepare("INSERT INTO bookings (workspace_id,tenant_id,booking_date,start_time,end_time,
            party_size,booking_rate_type,total_amount,booking_status,payment_status,notes)
            VALUES (?,?,?,?,?,?,?,?,'pending','unpaid',?)");
        $q->execute([$workspaceId,$tenantId,$quote['date'],$quote['start'],$quote['end'],$quote['party'],
            $quote['type'],$quote['amount'],$notes!==''?$notes:null]);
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
            WHEN b.booking_status='pending' AND CONCAT(b.booking_date,' ',b.start_time)<=? THEN 'expired'
            WHEN b.booking_status IN ('approved','active') AND CONCAT(b.booking_date,' ',b.end_time)<=? THEN 'completed'
            WHEN b.booking_status IN ('approved','active') AND CONCAT(b.booking_date,' ',b.start_time)<=? THEN 'active'
            ELSE b.booking_status END";
    }

    public function statusCounts(DateTimeImmutable $now): array
    {
        $clock=$now->format('Y-m-d H:i:s');
        $q=$this->db->prepare('SELECT '.self::statusSql().' AS label,COUNT(*) AS total FROM bookings b GROUP BY label ORDER BY label');
        $q->execute([$clock,$clock,$clock]);
        return $q->fetchAll();
    }

    /** Only this user's bookings or requests for their own listings; paginated. */
    public function list(int $userId,bool $owner,string $filter,int $workspace,int $page,DateTimeImmutable $now): array
    {
        $clock=$now->format('Y-m-d H:i:s');
        $where=$owner?'w.owner_id=?':'b.tenant_id=?';
        $params=[$clock,$clock,$clock,$userId];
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

    /** Optional scheduled CLI maintenance; conditional updates are idempotent. */
    public function refresh(DateTimeImmutable $now): array
    {
        $clock=$now->format('Y-m-d H:i:s');
        $counts=[];
        foreach ([
          'expired'=>["booking_status='pending'",'start_time'],
          'completed'=>["booking_status IN ('approved','active')",'end_time'],
          'active'=>["booking_status='approved'",'start_time']
        ] as $status=>[$where,$column]) {
            $q=$this->db->prepare("UPDATE bookings SET booking_status=? WHERE $where AND CONCAT(booking_date,' ',$column)<=?");
            $q->execute([$status,$clock]);
            $counts[$status]=$q->rowCount();
        }
        return $counts;
    }
}
