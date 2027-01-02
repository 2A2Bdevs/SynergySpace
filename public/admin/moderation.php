<?php
declare(strict_types=1);
require_once __DIR__.'/../../app/Services/ModerationService.php';
$admin=AdminMiddleware::requireAdmin();$actor=(int)$admin['user_id'];header('Cache-Control: no-store, private');
$service=new ModerationService(getDatabaseConnection());
$tab=is_string($_GET['tab']??null)&&in_array($_GET['tab'],['cases','listings','appeals'],true)?$_GET['tab']:'cases';
$page=max(1,min(100000,(int)(filter_var($_GET['page']??1,FILTER_VALIDATE_INT)?:1)));
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{
        AuthSession::requireCsrf();
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $decision=$_POST['decision']??null;$note=$_POST['note']??null;
        if(!$id || !is_string($decision) || !is_string($note))throw new DomainException('Invalid decision.');
        if($tab==='cases') $service->decideCase($actor,$id,$decision,$note);
        elseif($tab==='listings') $service->reviewListing($actor,$id,$decision,$note);
        elseif(in_array($decision,['accept','deny'],true)) $service->decideAppeal($actor,$id,$decision==='accept',$note);
        else throw new DomainException('Invalid appeal decision.');
        AuthSession::flash('Decision saved.',true);
    }catch(DomainException|InvalidArgumentException $e){AuthSession::flash($e->getMessage(),false);}
    catch(Throwable $e){error_log('Moderation decision failed: '.get_class($e));AuthSession::flash('The decision could not be saved. Check the database migration.',false);}
    header('Location: moderation.php?tab='.$tab.'&page='.$page,true,303);exit;
}
$rows=$service->adminQueue($tab,$page);$next=count($rows)>30;$rows=array_slice($rows,0,30);
$flash=AuthSession::pullFlash();$pageTitle='Trust & safety | Administration';$pageStylesheet='admin.css';$moderationStyles=true;
require __DIR__.'/../../views/layouts/public-header.php';
require __DIR__.'/../../views/pages/admin/moderation.php';
require __DIR__.'/../../views/layouts/footer.php';
