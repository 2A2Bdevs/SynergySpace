<?php
declare(strict_types=1);
// Creates isolated fixtures and deletes only their rows. Run on a backed-up LOCAL development database.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
if (!in_array('--local-test',$argv,true)) { fwrite(STDERR,"Use --local-test on a development database.\n"); exit(1); }
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../app/Services/BookingService.php';
require_once __DIR__.'/../app/Services/WorkspaceSetupService.php';
if (!in_array(DB_HOST,['127.0.0.1','localhost','::1'],true) || EMAIL_MODE!=='local') { fwrite(STDERR,"Local testing only.\n"); exit(1); }
$_SERVER['REMOTE_ADDR']='127.0.0.1'; $_SERVER['HTTP_HOST']='localhost';
function checkIntegration(bool $ok,string $name): void { if (!$ok) throw new RuntimeException('FAIL: '.$name); }
function mustReject(callable $f,string $name): void {
    try { $f(); } catch(DomainException|InvalidArgumentException) { return; }
    throw new RuntimeException('FAIL: expected rejection: '.$name);
}
function addFixture(PDO $db,string $sql,array $params):int { $q=$db->prepare($sql); $q->execute($params); return (int)$db->lastInsertId(); }
$db=null; $users=[]; $spaces=[]; $failure=false;
try {
    $db=getDatabaseConnection();
    $suffix=bin2hex(random_bytes(6));
    for($i=0;$i<4;$i++) {
        $users[]=addFixture($db,"INSERT INTO users (email,password_hash,account_status,email_verified_at,email_verification_method) VALUES (?,?,'active',NOW(),'local')",["phase6-$suffix-$i@example.invalid",password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT)]);
        addFixture($db,'INSERT INTO user_profiles (user_id,full_name) VALUES (?,?)',[$users[$i],"Phase6 test $i"]);
    }
    [$owner,$a,$b,$c]=$users;
    $date=BookingRules::now()->modify('+2 days')->format('Y-m-d');
    for($i=0;$i<2;$i++) {
        $spaces[]=addFixture($db,"INSERT INTO workspaces (owner_id,title,description,workspace_type,address,city,hourly_rate,daily_rate,capacity,status,verification_status) VALUES (?,?,'Test','room','Test','Test',1.50,10.00,3,'published','verified')",[$owner,"Phase6 test $suffix $i"]);
        addFixture($db,'INSERT INTO workspace_opening_hours (workspace_id,day_of_week,effective_from,start_time,end_time) VALUES (?,?,?,?,?)',[$spaces[$i],(int)WorkspaceSchedule::date($date)->format('N'),$date,'09:00:00','17:00:00']);
    }
    [$w,$w2]=$spaces; $service=new BookingService($db); $model=new Booking($db);
    $make=function(int $user,int $space,string $start,string $end,int $party)use($service,$date):int {
        $q=$service->quote($user,$space,$date,'hourly',$start,$end,$party,'Test only');
        return $service->create($user,$space,$date,'hourly',$start,$end,$party,'Test only',$q['amount']);
    };
    $one=$make($a,$w,'10:00','11:00',2);
    checkIntegration($model->find($one)['total_amount']==='3.00','server-calculated price');
    $two=$make($b,$w,'10:00','11:00',1);
    mustReject(fn()=>$make($c,$w,'10:00','11:00',1),'full capacity');
    mustReject(fn()=>$make($a,$w2,'10:30','11:30',1),'overlap across workspace');
    mustReject(fn()=>$make($owner,$w,'12:00','13:00',1),'self booking');
    mustReject(fn()=>$make($c,$w,'08:00','10:00',1),'outside opening hours');
    mustReject(fn()=>$service->create($c,$w,$date,'hourly','12:00','13:00',1,'','0.01'),'tampered amount');
    mustReject(fn()=>$service->change($c,$one,true,'approve'),'unauthorized approval');
    mustReject(fn()=>$service->change($b,$one,false,'cancel'),'unauthorized cancellation');
    $setup=new WorkspaceSetupService($db);
    mustReject(fn()=>$setup->addSlots($owner,$w,$date,'','10:00','11:00','blocked'),'schedule protects pending');
    $service->change($owner,$one,true,'approve');
    checkIntegration($model->find($one)['booking_status']==='approved','approved');
    $service->change($owner,$two,true,'reject');
    $three=$make($c,$w,'10:00','11:00',1);
    $adjacent=$make($c,$w,'11:00','12:00',1);
    $service->change($c,$three,false,'cancel');
    $service->change($c,$adjacent,false,'cancel');
    $service->change($a,$one,false,'cancel');
    $daily=$service->quote($c,$w,$date,'daily','','',3,'');
    checkIntegration($daily['amount']==='30.00','full-day quote');
    $four=$service->create($c,$w,$date,'daily','09:00','17:00',3,'',$daily['amount']);
    $service->change($owner,$four,true,'approve');
    checkIntegration($service->listing($owner,true,'approved',$w,1)['filtered']===1,'owner list');
    checkIntegration($service->listing($c,false,'approved',0,1)['filtered']===1,'tenant list');
    checkIntegration($service->listing($b,false,'approved',0,1)['filtered']===0,'history isolation');
    $fresh=$make($a,$w2,'09:00','10:00',1);
    $due=$make($b,$w2,'10:00','11:00',1);
    $service->change($c,$four,false,'cancel');
    $rejected=$make($c,$w2,'10:00','11:00',1);
    $service->change($owner,$rejected,true,'reject');
    $db->prepare('UPDATE bookings SET created_at=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 31 MINUTE) WHERE booking_id IN (?,?)')->execute([$due,$rejected]);
    checkIntegration(($model->pendingByWorkspace($owner,BookingRules::now())[$w2]??0)===2,'owner notification count');
    checkIntegration($model->pendingByWorkspace($a,BookingRules::now())===[],'unrelated owner has no counts');
    $auto=$service->autoApproveDue($owner);
    checkIntegration($auto['auto_approved']===1,'only overdue eligible request approved');
    checkIntegration($model->find($due)['booking_status']==='approved','automatic persisted approval');
    checkIntegration($model->find($fresh)['booking_status']==='pending','fresh request remains pending');
    checkIntegration($model->find($rejected)['booking_status']==='rejected','rejected never revived');
    checkIntegration(($model->pendingByWorkspace($owner,BookingRules::now())[$w2]??0)===1,'badge decreases');
    checkIntegration($service->autoApproveDue($owner)['auto_approved']===0,'automatic approval idempotent');
    $db->prepare('UPDATE bookings SET created_at=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 31 MINUTE) WHERE booking_id=?')->execute([$fresh]);
    $db->prepare("UPDATE users SET account_status='suspended' WHERE user_id=?")->execute([$a]);
    checkIntegration($service->autoApproveDue($owner)['auto_approved']===0,'suspended tenant not approved');
    checkIntegration($model->find($fresh)['booking_status']==='pending','ineligible request stays pending');
    $demoMake=function(int $user,string $start,string $end)use($service,$date,$w2):int {
        $q=$service->quote($user,$w2,$date,'hourly',$start,$end,1,'Demo test','online_demo');
        return $service->create($user,$w2,$date,'hourly',$start,$end,1,'Demo test',$q['amount'],'online_demo');
    };
    $demo=$demoMake($b,'12:00','13:00');
    $service->change($owner,$demo,true,'approve');
    checkIntegration($model->find($demo)['payment_status']==='pending','demo awaiting payment');
    $service->change($b,$demo,false,'pay_demo');
    checkIntegration($model->find($demo)['payment_status']==='paid','demo payment');
    mustReject(fn()=>$service->change($b,$demo,false,'pay_demo'),'duplicate payment');
    $service->change($b,$demo,false,'cancel');
    checkIntegration($model->find($demo)['payment_status']==='refunded','demo cancellation refund');
    $expiredDemo=$demoMake($c,'13:00','14:00');
    $service->change($owner,$expiredDemo,true,'approve');
    $db->prepare('UPDATE bookings SET payment_due_epoch=? WHERE booking_id=?')->execute([time()-1,$expiredDemo]);
    $service->autoApproveDue($owner);
    checkIntegration($model->find($expiredDemo)['booking_status']==='rejected','unpaid demo rejected');
    mustReject(fn()=>$service->change($c,$expiredDemo,false,'pay_demo'),'late payment rejected');
    $make($b,$w2,'13:00','14:00',3);
    echo "PASS: booking integration fixtures, capacity, pricing, authorization, schedule protection and status transitions.\n";
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); $failure=true; }
finally {
    if ($db) {
        try {
            foreach ($spaces as $id) {
                $db->prepare('DELETE p FROM payments p JOIN bookings b ON b.booking_id=p.booking_id WHERE b.workspace_id=?')->execute([$id]);
                $db->prepare('DELETE FROM bookings WHERE workspace_id=?')->execute([$id]);
                $db->prepare('DELETE FROM workspaces WHERE workspace_id=?')->execute([$id]);
            }
            foreach($users as $id) $db->prepare('DELETE FROM users WHERE user_id=?')->execute([$id]);
        } catch(Throwable $e) { fwrite(STDERR,"Cleanup failed. Check Phase6 test fixtures.\n"); $failure=true; }
    }
}
exit($failure?1:0);
