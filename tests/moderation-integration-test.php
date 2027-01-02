<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||!in_array('--local-test',$argv??[],true)){http_response_code(404);exit(1);}
require_once __DIR__.'/../app/Services/ModerationService.php';
require_once __DIR__.'/../app/Services/AdminUserService.php';
require_once __DIR__.'/../app/Models/Workspace.php';
if(EMAIL_MODE!=='local'||!in_array(DB_HOST,['127.0.0.1','localhost','::1'],true))exit('Local test only.');
$_SERVER['REMOTE_ADDR']='127.0.0.1';$_SERVER['HTTP_HOST']='localhost';
$db=getDatabaseConnection();$service=new ModerationService($db);$users=[];$spaces=[];$bookings=[];$failed=false;
function mInsert(PDO $db,string $sql,array $params):int{$q=$db->prepare($sql);$q->execute($params);return (int)$db->lastInsertId();}
function mCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('FAIL '.$label);}
function mReject(callable $fn):void{try{$fn();}catch(DomainException){return;}throw new RuntimeException('Expected rejection');}
try{
    $suffix=bin2hex(random_bytes(6));
    for($i=0;$i<4;$i++){
        $users[]=mInsert($db,"INSERT INTO users(email,password_hash,account_status,email_verified_at,email_verification_method) VALUES (?,?,'active',NOW(),'local')",["mod-$suffix-$i@example.invalid",password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT)]);
        mInsert($db,'INSERT INTO user_profiles(user_id,full_name) VALUES (?,?)',[$users[$i],'Moderation fixture '.$i]);
    }
    [$admin,$owner,$tenant,$other]=$users;
    mInsert($db,"INSERT INTO user_roles(user_id,role_id) SELECT ?,role_id FROM roles WHERE role_name='admin'",[$admin]);
    mCheck(AdminMiddleware::isAdmin($admin,$db),'fixture administrator');
    $spaces[]=mInsert($db,"INSERT INTO workspaces(owner_id,title,description,workspace_type,address,city,status,hourly_rate,capacity) VALUES (?,?,'fixture','room','Test','Test','published',1,10)",[$owner,'Trust test '.$suffix]);
    $w=$spaces[0];$model=new Workspace($db);
    mCheck(!in_array($w,array_map('intval',array_column($model->findPublished(),'workspace_id')),true),'pending hidden');
    mReject(fn()=>$service->reviewListing($tenant,$w,'verified','not administrator'));
    $service->reviewListing($admin,$w,'verified','Fixture ownership checked');
    mCheck(in_array($w,array_map('intval',array_column($model->findPublished(),'workspace_id')),true),'verified visible');
    for($i=0;$i<3;$i++){
        $bookings[]=mInsert($db,"INSERT INTO bookings(workspace_id,tenant_id,booking_date,start_time,end_time,booking_status) VALUES (?,?,DATE_SUB(CURDATE(),INTERVAL 1 DAY),?,?, 'completed')",[$w,$tenant,sprintf('%02d:00:00',9+$i),sprintf('%02d:00:00',10+$i)]);
        $bid=$bookings[$i]; $service->report($owner,0,$bid,'no_show','Fixture attendance evidence');
        mReject(fn()=>$service->report($owner,0,$bid,'no_show','Duplicate'));
        mCheck((new User($db))->findById($tenant)['account_status']==='active','report alone does not suspend');
        $q=$db->prepare('SELECT case_id FROM moderation_cases WHERE booking_id=?');$q->execute([$bid]);$case=(int)$q->fetchColumn();
        $service->decideCase($admin,$case,'confirmed','Evidence independently confirmed');
        mReject(fn()=>$service->decideCase($admin,$case,'confirmed','Duplicate'));
    }
    mCheck((new User($db))->findById($tenant)['account_status']==='suspended','third confirmed incident suspends');
    $r=$service->latestRestriction($tenant);mCheck((int)$r['ends_epoch']>(int)$r['started_epoch'],'timed restriction');
    $service->appeal($tenant,'Fixture appeal');mReject(fn()=>$service->appeal($tenant,'Duplicate appeal'));
    $service->decideAppeal($admin,(int)$r['restriction_id'],true,'Fixture reconsideration');
    mCheck((new User($db))->findById($tenant)['account_status']==='active','accepted appeal restores');
    $adminService=new AdminUserService($db,$admin);
    $adminService->changeStatus($tenant,'suspended','Fixture temporary restriction',1);
    $r=$service->latestRestriction($tenant);$db->prepare('UPDATE moderation_restrictions SET ends_epoch=? WHERE restriction_id=?')->execute([time()-1,$r['restriction_id']]);
    mCheck($service->reactivateDue($tenant)===1,'timed expiry');mCheck($service->reactivateDue($tenant)===0,'expiry idempotent');
    $service->report($other,$w,0,'fake_listing','Fixture listing evidence');
    $q=$db->prepare("SELECT case_id FROM moderation_cases WHERE workspace_id=? AND category='fake_listing'");$q->execute([$w]);$case=(int)$q->fetchColumn();
    $service->decideCase($admin,$case,'confirmed','Fixture fraud investigation');
    mCheck((new User($db))->findById($owner)['account_status']==='suspended','confirmed fake suspends');
    mCheck($service->latestRestriction($owner)['ends_epoch']===null,'indefinite');
    mCheck(!in_array($w,array_map('intval',array_column($model->findPublished(),'workspace_id')),true),'fake hidden');
    mCheck($service->reactivateDue($owner)===0,'indefinite never expires');
    mCheck((new UserDeletion($db))->collect($owner)['counts']['moderation_cases']>=1,'deletion includes moderation');
    (new UserDeletion($db))->assertSchema();
    echo "PASS: moderation verification, reports, warnings, sanctions, appeals, expiry and deletion schema.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);$failed=true;}
finally{
    try{foreach($bookings as $id)$db->prepare('DELETE FROM bookings WHERE booking_id=?')->execute([$id]);foreach($spaces as $id)$db->prepare('DELETE FROM workspaces WHERE workspace_id=?')->execute([$id]);foreach($users as $id)$db->prepare('DELETE FROM users WHERE user_id=?')->execute([$id]);}
    catch(Throwable $e){fwrite(STDERR,'Fixture cleanup failed. '.get_class($e).PHP_EOL);$failed=true;}
}
exit($failed?1:0);
