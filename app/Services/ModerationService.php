<?php
declare(strict_types=1);
require_once __DIR__.'/../Middleware/AdminMiddleware.php';
require_once __DIR__.'/BookingRules.php';

final class ModerationService
{
    public const CATEGORIES=['fake_listing'=>'Fake workspace listing','fraud'=>'Suspected fraud','harassment'=>'Harassment','spam'=>'Spam','no_show'=>'Missed reservation','other'=>'Other concern'];
    public function __construct(private PDO $db) {}
    private function query(string $sql,array $params=[]): PDOStatement {
        $q=$this->db->prepare($sql); $q->execute($params); return $q;
    }
    private function transaction(callable $work): mixed {
        $this->db->beginTransaction();
        try { $result=$work(); $this->db->commit(); return $result; }
        catch(Throwable $e){ if($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    private static function note(string $text,int $max=2000): string {
        $text=trim($text);
        if(!preg_match('//u',$text) || preg_match_all('/./us',$text)>$max || strlen($text)>$max*4 || $text==='') throw new DomainException('Enter a reason or evidence of at most '.$max.' characters.');
        return $text;
    }
    private function lockUsers(array $ids): array {
        $ids=array_values(array_unique($ids)); sort($ids,SORT_NUMERIC);
        $rows=$this->query('SELECT * FROM users WHERE user_id IN ('.implode(',',array_fill(0,count($ids),'?')).') ORDER BY user_id FOR UPDATE',$ids)->fetchAll();
        return array_column($rows,null,'user_id');
    }
    private function active(?array $u): bool {
        return $u && $u['account_status']==='active' && EmailService::verificationAccepted($u);
    }
    private function admin(array $users,int $actor,int $target): void {
        if($actor===$target || !$this->active($users[$actor]??null) || !isset($users[$target]) ||
            !AdminMiddleware::isAdmin($actor,$this->db) || AdminMiddleware::isAdmin($target,$this->db))
            throw new DomainException('That account cannot be managed through moderation.');
    }
    public function reportContext(int $actor,int $workspace,int $booking): array {
        if($booking>0){
            $row=$this->query('SELECT b.*,w.owner_id,w.title FROM bookings b JOIN workspaces w ON w.workspace_id=b.workspace_id WHERE b.booking_id=?',[$booking])->fetch();
            if(!$row || !in_array($actor,[(int)$row['owner_id'],(int)$row['tenant_id']],true)) throw new DomainException('Booking not found or access denied.');
            return ['target'=>$actor===(int)$row['owner_id']?(int)$row['tenant_id']:(int)$row['owner_id'],'workspace'=>(int)$row['workspace_id'],'booking'=>$booking,'title'=>$row['title'],'owner'=>(int)$row['owner_id'],'completed'=>BookingRules::status($row,BookingRules::now())==='completed'];
        }
        $row=$this->query("SELECT w.workspace_id,w.owner_id,w.title FROM workspaces w JOIN users u ON u.user_id=w.owner_id WHERE w.workspace_id=? AND w.status='published' AND w.verification_status='verified' AND u.account_status='active'",[$workspace])->fetch();
        if(!$row || (int)$row['owner_id']===$actor) throw new DomainException('Listing not found or access denied.');
        return ['target'=>(int)$row['owner_id'],'workspace'=>$workspace,'booking'=>null,'title'=>$row['title'],'owner'=>(int)$row['owner_id'],'completed'=>false];
    }
    public function report(int $actor,int $workspace,int $booking,string $category,string $evidence): void {
        if(!isset(self::CATEGORIES[$category])) throw new DomainException('Choose a report category.');
        $evidence=self::note($evidence);
        $initial=$this->reportContext($actor,$workspace,$booking);
        $this->transaction(function()use($actor,$workspace,$booking,$category,$evidence,$initial){
            $users=$this->lockUsers([$actor,$initial['target']]);
            $ctx=$this->reportContext($actor,$workspace,$booking);
            if($ctx['target']!==$initial['target'] || !$this->active($users[$actor]??null) || !isset($users[$ctx['target']]) || $ctx['target']===$actor) throw new DomainException('Report unavailable.');
            if($category==='fake_listing' && $ctx['target']!==$ctx['owner']) throw new DomainException('Fake listing reports must concern its owner.');
            if($category==='no_show' && (!$ctx['booking'] || !$ctx['completed'] || $actor!==$ctx['owner'])) throw new DomainException('Only the owner can report a missed completed booking; an administrator must assess attendance evidence.');
            if($this->query("SELECT 1 FROM moderation_cases WHERE reporter_id=? AND target_id=? AND workspace_id=? AND booking_id <=> ? AND category=? AND state IN ('open','confirmed') LIMIT 1",[$actor,$ctx['target'],$ctx['workspace'],$ctx['booking'],$category])->fetchColumn()) throw new DomainException('You already submitted this concern.');
            if((int)$this->query("SELECT COUNT(*) FROM moderation_cases WHERE reporter_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 1 DAY)",[$actor])->fetchColumn()>=10) throw new DomainException('Daily report limit reached. Contact support for urgent issues.');
            $this->query('INSERT INTO moderation_cases (reporter_id,target_id,workspace_id,booking_id,category,evidence) VALUES (?,?,?,?,?,?)',[$actor,$ctx['target'],$ctx['workspace'],$ctx['booking'],$category,$evidence]);
        });
    }
    public function submitListing(int $actor,int $id): void {
        $this->transaction(function()use($actor,$id){
            $users=$this->lockUsers([$actor]);
            if(!$this->active($users[$actor]??null)) throw new DomainException('An active verified account is required.');
            $row=$this->query('SELECT * FROM workspaces WHERE workspace_id=? FOR UPDATE',[$id])->fetch();
            if(!$row || (int)$row['owner_id']!==$actor || $row['verification_status']==='held') throw new DomainException('Listing unavailable for submission. A held listing requires administrator review.');
            if($row['status']==='published' && in_array($row['verification_status'],['pending','verified'],true)) throw new DomainException('Already submitted or verified.');
            $this->query("UPDATE workspaces SET status='published',verification_status='pending',verification_note=NULL,verification_reviewed_at=NULL WHERE workspace_id=?",[$id]);
        });
    }
    public function reviewListing(int $actor,int $id,string $decision,string $note): void {
        if(!in_array($decision,['verified','held','rejected'],true)) throw new DomainException('Invalid decision.');
        $note=self::note($note,1000);
        $owner=(int)$this->query('SELECT owner_id FROM workspaces WHERE workspace_id=?',[$id])->fetchColumn();
        if(!$owner) throw new DomainException('Listing not found.');
        $this->transaction(function()use($actor,$id,$decision,$note,$owner){
            $users=$this->lockUsers([$actor,$owner]);
            // Admin may review own listing? No self-verification; another admin must review it.
            if($actor===$owner || !$this->active($users[$actor]??null) || !AdminMiddleware::isAdmin($actor,$this->db)) throw new DomainException('Independent administrator review required.');
            $row=$this->query('SELECT * FROM workspaces WHERE workspace_id=? FOR UPDATE',[$id])->fetch();
            if(!$row || (int)$row['owner_id']!==$owner || $row['status']!=='published') throw new DomainException('Listing not submitted.');
            if($decision==='verified' && !$this->active($users[$owner]??null)) throw new DomainException('Owner must be active and verified.');
            $this->query('UPDATE workspaces SET verification_status=?,verification_note=?,verification_reviewed_at=NOW() WHERE workspace_id=?',[$decision,$note,$id]);
            if($decision!=='verified') $this->query("UPDATE bookings SET booking_status='rejected' WHERE workspace_id=? AND booking_status='pending' AND payment_status='unpaid'",[$id]);
        });
    }
    // Called only with target user row locked inside a transaction.
    public function applyRestriction(int $target,int $actor,string $kind,string $reason,?int $days=null,?int $case=null): void {
        $reason=self::note($reason,1000);
        if(!in_array($kind,['suspended','deactivated'],true) || ($days!==null && !in_array($days,[1,7,30],true)) || ($kind==='deactivated' && $days!==null)) throw new DomainException('Invalid restriction.');
        $now=time();
        $this->query("UPDATE moderation_restrictions SET closed_epoch=?,closed_by=?,closure_note='Superseded by new decision',appeal_note=IF(appeal_state='pending','Superseded by new decision',appeal_note),appeal_state=IF(appeal_state='pending','closed',appeal_state) WHERE user_id=? AND closed_epoch IS NULL",[$now,$actor,$target]);
        $this->query('INSERT INTO moderation_restrictions (user_id,actor_id,case_id,kind,reason,started_epoch,ends_epoch) VALUES (?,?,?,?,?,?,?)',[$target,$actor,$case,$kind,$reason,$now,$days===null?null:$now+$days*86400]);
        $this->query('UPDATE users SET account_status=? WHERE user_id=?',[$kind==='suspended'?'suspended':'deleted',$target]);
        // Release unconfirmed unpaid requests; never silently cancel confirmed/paid reservations.
        $this->query("UPDATE bookings b JOIN workspaces w ON w.workspace_id=b.workspace_id SET b.booking_status='rejected' WHERE (b.tenant_id=? OR w.owner_id=?) AND b.booking_status='pending' AND b.payment_status='unpaid'",[$target,$target]);
        // Listings keep editorial status; public visibility requires active owner. Payment/booking history stays.
    }
    public function activateLocked(int $target,int $actor,string $note): void {
        $note=self::note($note,1000);
        $this->query("UPDATE moderation_restrictions SET appeal_note=IF(appeal_state='pending',?,appeal_note),appeal_state=IF(appeal_state='pending','accepted',appeal_state),closed_epoch=?,closed_by=?,closure_note=? WHERE user_id=? AND closed_epoch IS NULL",[$note,time(),$actor,$note,$target]);
        $this->query("UPDATE users SET account_status='active' WHERE user_id=?",[$target]);
    }
    public function decideCase(int $actor,int $id,string $decision,string $note): void {
        if(!in_array($decision,['confirmed','dismissed'],true)) throw new DomainException('Invalid case decision.');
        $note=self::note($note);
        $target=(int)$this->query('SELECT target_id FROM moderation_cases WHERE case_id=?',[$id])->fetchColumn();
        if(!$target) throw new DomainException('Case not found.');
        $this->transaction(function()use($actor,$id,$decision,$note,$target){
            $users=$this->lockUsers([$actor,$target]);
            if($actor===$target || !$this->active($users[$actor]??null) || !isset($users[$target]) || !AdminMiddleware::isAdmin($actor,$this->db)) throw new DomainException('Independent administrator review required.');
            $protected=AdminMiddleware::isAdmin($target,$this->db);
            $row=$this->query('SELECT * FROM moderation_cases WHERE case_id=? FOR UPDATE',[$id])->fetch();
            if(!$row || (int)$row['target_id']!==$target || $row['state']!=='open') throw new DomainException('Case already reviewed.');
            if($decision==='confirmed' && $row['category']==='no_show'){
                if(!$row['booking_id'] || $this->query("SELECT 1 FROM moderation_cases WHERE booking_id=? AND target_id=? AND category='no_show' AND state='confirmed' LIMIT 1",[$row['booking_id'],$target])->fetchColumn()) throw new DomainException('This incident has already been counted or the booking is missing.');
            }
            $this->query('UPDATE moderation_cases SET state=?,reviewed_by=?,decision_note=?,reviewed_at=NOW() WHERE case_id=?',[$decision,$actor,$note,$id]);
            if($decision!=='confirmed') return;
            if($row['category']==='fake_listing' && $row['workspace_id']){
                $this->query("UPDATE workspaces SET verification_status='held',verification_note='Confirmed fake listing; contact moderation.',verification_reviewed_at=NOW() WHERE workspace_id=? AND owner_id=?",[$row['workspace_id'],$target]);
            }
            if(in_array($row['category'],['fraud','fake_listing'],true)){
                // Do not convert a deactivated account into a timed suspension.
                if(!$protected && $users[$target]['account_status']!=='deleted') $this->applyRestriction($target,$actor,'suspended','Confirmed '.$row['category'].' — administrator review required.',null,$id);
            } elseif(!$protected && $row['category']==='no_show' && $users[$target]['account_status']==='active'){
                $count=(int)$this->query("SELECT COUNT(*) FROM moderation_cases WHERE target_id=? AND category='no_show' AND state='confirmed' AND reviewed_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)",[$target])->fetchColumn();
                if($count>=3) $this->applyRestriction($target,$actor,'suspended','Three or more independently confirmed missed bookings within 30 days.',1,$id);
            }
        });
    }
    public function latestRestriction(int $id): ?array {
        return $this->query('SELECT * FROM moderation_restrictions WHERE user_id=? ORDER BY restriction_id DESC LIMIT 1',[$id])->fetch()?:null;
    }
    public function history(int $id): array {
        return $this->query('SELECT * FROM moderation_restrictions WHERE user_id=? ORDER BY restriction_id DESC LIMIT 50',[$id])->fetchAll();
    }
    // Appeals use password-proven, verified accounts; no normal sign-in is granted.
    public function appeal(int $id,string $message): void {
        $message=self::note($message);
        $this->transaction(function()use($id,$message){
            $users=$this->lockUsers([$id]);
            if(($users[$id]['account_status']??null)!=='suspended' || !EmailService::verificationAccepted($users[$id])) throw new DomainException('No appealable suspension.');
            $r=$this->latestRestriction($id);
            if(!$r || $r['closed_epoch']!==null || $r['kind']!=='suspended' || $r['appeal_state']!==null) throw new DomainException('No new appeal can be submitted for this decision.');
            $this->query("UPDATE moderation_restrictions SET appeal_text=?,appeal_epoch=?,appeal_state='pending' WHERE restriction_id=?",[$message,time(),$r['restriction_id']]);
        });
    }
    public function decideAppeal(int $actor,int $id,bool $accept,string $note): void {
        $note=self::note($note,1000);
        $target=(int)$this->query('SELECT user_id FROM moderation_restrictions WHERE restriction_id=?',[$id])->fetchColumn();
        if(!$target) throw new DomainException('Appeal not found.');
        $this->transaction(function()use($actor,$id,$accept,$note,$target){
            $users=$this->lockUsers([$actor,$target]); $this->admin($users,$actor,$target);
            $r=$this->latestRestriction($target);
            if(!$r || (int)$r['restriction_id']!==$id || $r['appeal_state']!=='pending' || $r['closed_epoch']!==null || $users[$target]['account_status']!=='suspended') throw new DomainException('Appeal no longer pending.');
            if($accept) $this->activateLocked($target,$actor,$note);
            else $this->query("UPDATE moderation_restrictions SET appeal_state='denied',appeal_note=? WHERE restriction_id=?",[$note,$id]);
        });
    }
    public function reactivateDue(?int $member=null): int {
        $sql="SELECT r.user_id FROM moderation_restrictions r JOIN users u ON u.user_id=r.user_id WHERE u.account_status='suspended' AND r.kind='suspended' AND r.closed_epoch IS NULL AND r.ends_epoch IS NOT NULL AND r.ends_epoch<=?";
        $params=[time()]; if($member!==null){$sql.=' AND r.user_id=?';$params[]=$member;}
        $ids=$this->query($sql.' LIMIT 200',$params)->fetchAll(PDO::FETCH_COLUMN); $count=0;
        foreach($ids as $uid){
            $id=(int)$uid;
            $count+=$this->transaction(function()use($id){
                $users=$this->lockUsers([$id]); $r=$this->latestRestriction($id); $now=time();
                if(!$r || $r['closed_epoch']!==null || $r['kind']!=='suspended' || $r['ends_epoch']===null || (int)$r['ends_epoch']>$now || ($users[$id]['account_status']??null)!=='suspended' || AdminMiddleware::isAdmin($id,$this->db)) return 0;
                $this->query("UPDATE moderation_restrictions SET appeal_note=IF(appeal_state='pending','Suspension expired',appeal_note),appeal_state=IF(appeal_state='pending','closed',appeal_state),closed_epoch=?,closure_note='Timed suspension expired' WHERE restriction_id=?",[$now,$r['restriction_id']]);
                $this->query("UPDATE users SET account_status='active' WHERE user_id=? AND account_status='suspended'",[$id]);
                return 1;
            });
        }
        return $count;
    }
    public function adminQueue(string $tab,int $page): array {
        $offset=(max(1,min(100000,$page))-1)*30;
        $sql=match($tab){
            'listings'=>"SELECT w.*,u.email FROM workspaces w JOIN users u ON u.user_id=w.owner_id WHERE w.status='published' ORDER BY FIELD(w.verification_status,'pending','held','rejected','verified'),w.workspace_id DESC",
            'appeals'=>"SELECT r.*,u.email FROM moderation_restrictions r JOIN users u ON u.user_id=r.user_id WHERE r.appeal_state IS NOT NULL ORDER BY (r.appeal_state='pending' AND r.closed_epoch IS NULL) DESC,r.restriction_id DESC",
            default=>"SELECT c.*,u.email AS target_email,p.email AS reporter_email,(SELECT COUNT(DISTINCT x.reporter_id) FROM moderation_cases x WHERE x.target_id=c.target_id AND x.category=c.category AND x.state='open') AS related_reporters FROM moderation_cases c JOIN users u ON u.user_id=c.target_id JOIN users p ON p.user_id=c.reporter_id ORDER BY (c.state='open') DESC,(c.category IN ('fraud','fake_listing')) DESC,related_reporters DESC,c.case_id DESC"
        };
        return $this->query($sql.' LIMIT 31 OFFSET '.$offset)->fetchAll();
    }
}
