<?php
declare(strict_types=1);
require_once __DIR__.'/../app/Services/ModerationService.php';
AuthSession::start(); header('Cache-Control: no-store, private');
$id=(int)($_SESSION['moderation_appeal_user']??0);
if(!$id || (int)($_SESSION['moderation_appeal_until']??0)<=time()){header('Location: login.php',true,303);exit;}
$db=getDatabaseConnection();$service=new ModerationService($db);
$user=(new User($db))->findById($id);
if(!$user || !EmailService::verificationAccepted($user)){unset($_SESSION['moderation_appeal_user'],$_SESSION['moderation_appeal_until']);header('Location: login.php',true,303);exit;}
$service->reactivateDue($id); $user=(new User($db))->findById($id);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    try{AuthSession::requireCsrf();$message=$_POST['message']??'';if(!is_string($message))throw new DomainException('Invalid message.');$service->appeal($id,$message);AuthSession::flash('Appeal submitted for review.',true);}
    catch(DomainException|InvalidArgumentException $e){AuthSession::flash($e->getMessage(),false);}
    catch(Throwable $e){error_log('Appeal failed: '.get_class($e));AuthSession::flash('Could not submit the appeal.',false);}
    header('Location: account-restriction.php',true,303);exit;
}
$r=$service->latestRestriction($id);$flash=AuthSession::pullFlash();$pageTitle='Account restriction | SynergySpace';$pageStylesheet='workspace-royal.css';$moderationStyles=true;
$e=static fn(mixed $v):string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
require __DIR__.'/../views/layouts/public-header.php';
?>
<main class="roy-page"><div class="container roy-container mod-wrap">
<section class="roy-banner"><div><h1>Account restriction</h1><p>This limited session does not grant access to bookings or other member functions.</p></div><a class="roy-btn roy-btn-light" href="login.php">Return to login</a></section>
<section class="roy-panel">
<?php if($flash['message']!==''): ?><p class="roy-flash <?= $flash['success']?'success':'error' ?>"><?= $e($flash['message']) ?></p><?php endif; ?>
<?php if($user['account_status']==='active'): ?><h2>Your account is active again</h2><p>Log in again to use SynergySpace.</p><a class="roy-btn roy-btn-primary" href="login.php">Log in</a>
<?php elseif($user['account_status']==='suspended'): ?>
<h2>Suspended account</h2><p><?= $e($r['reason']??'Legacy suspension. Contact an administrator.') ?></p>
<?php if($r && $r['closed_epoch']===null): ?><p><strong>End:</strong> <?= $r['ends_epoch']===null?'Administrator review required':$e(date('M j, Y H:i:s',(int)$r['ends_epoch'])) ?></p>
<?php if($r['appeal_state']!==null): ?><p><strong>Appeal:</strong> <?= $e(ucfirst($r['appeal_state'])) ?></p><?php if($r['appeal_note']): ?><p><?= $e($r['appeal_note']) ?></p><?php endif; ?>
<?php else: ?><form class="mod-form" method="post"><input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>"><label>Request review<textarea name="message" maxlength="2000" rows="5" required placeholder="Explain why the decision should be reconsidered."></textarea></label><button class="roy-btn roy-btn-primary" type="submit">Submit appeal</button></form><?php endif; ?>
<?php endif; ?>
<?php else: ?><p>Your account is deactivated. Contact an administrator to request restoration.</p><?php endif; ?>
<p class="roy-help">This appeal-only session expires after 15 minutes. To check the decision later, enter your credentials on the login page again.</p>
</section></div></main>
<?php require __DIR__.'/../views/layouts/footer.php'; ?>
