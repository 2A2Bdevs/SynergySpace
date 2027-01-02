<?php
declare(strict_types=1);
require_once __DIR__.'/../app/Services/ModerationService.php';
$actor=AuthMiddleware::userId();
header('Cache-Control: no-store, private');
$db=getDatabaseConnection(); $service=new ModerationService($db);
$int=static fn(mixed $x):int=>(int)(filter_var($x,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0);
$str=static fn(mixed $x):string=>is_string($x)?$x:'';
$workspace=$int($_GET['workspace_id']??0); $booking=$int($_GET['booking_id']??0);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    $workspace=$int($_POST['workspace_id']??0); $booking=$int($_POST['booking_id']??0);
    try{
        AuthSession::requireCsrf();
        $action=$str($_POST['action']??'');
        if($action==='submit_listing') {$service->submitListing($actor,$workspace); AuthSession::flash('Listing submitted for verification.',true);}
        elseif($action==='report') {$service->report($actor,$workspace,$booking,$str($_POST['category']??''),$str($_POST['evidence']??'')); AuthSession::flash('Report received. An administrator will review the evidence.',true);}
        else throw new DomainException('Unknown action.');
        header('Location: trust-safety.php',true,303); exit;
    }catch(DomainException|InvalidArgumentException $e){AuthSession::flash($e->getMessage(),false);}
    catch(Throwable $e){error_log('Moderation report: '.get_class($e)); AuthSession::flash('Could not save this request.',false);}
    header('Location: trust-safety.php'.($booking?'?booking_id='.$booking:($workspace?'?workspace_id='.$workspace:'')),true,303);exit;
}
$context=null; $error='';
if($workspace || $booking){try{$context=$service->reportContext($actor,$workspace,$booking);}catch(DomainException $e){$error=$e->getMessage();}}
$q=$db->prepare('SELECT case_id,category,state,created_at FROM moderation_cases WHERE reporter_id=? ORDER BY case_id DESC LIMIT 50');$q->execute([$actor]);$reports=$q->fetchAll();
$q=$db->prepare("SELECT COUNT(*) FROM moderation_cases WHERE target_id=? AND category='no_show' AND state='confirmed' AND reviewed_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)");$q->execute([$actor]);$warnings=(int)$q->fetchColumn();
$flash=AuthSession::pullFlash(); $pageTitle='Trust & safety | SynergySpace'; $pageStylesheet='workspace-royal.css';$moderationStyles=true;
require __DIR__.'/../views/layouts/public-header.php';
require __DIR__.'/../views/pages/trust-safety.php';
require __DIR__.'/../views/layouts/footer.php';
