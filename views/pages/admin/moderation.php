<?php $e=static fn(mixed $v):string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); ?>
<main class="admin-shell">
 <aside class="admin-sidebar" aria-label="Administration navigation"><div class="admin-sidebar-brand">Administration</div><nav>
 <a class="admin-nav" href="index.php">Overview</a><a class="admin-nav" href="users.php">Manage users</a><a class="admin-nav active" href="moderation.php" aria-current="page">Trust &amp; safety</a><a class="admin-nav" href="../index.php">Return to website</a></nav></aside>
 <section class="admin-main">
  <header class="admin-heading"><div><h1>Trust &amp; safety</h1><p>Review listings, investigate reported concerns and resolve account appeals.</p></div></header>
  <nav class="mod-tabs" aria-label="Moderation sections"><?php foreach(['cases'=>'Reports','listings'=>'Workspace verification','appeals'=>'Appeals'] as $k=>$label): ?><a class="button <?= $tab===$k?'button-primary':'button-secondary' ?>" href="?tab=<?= $k ?>" <?= $tab===$k?'aria-current="page"':'' ?>><?= $label ?></a><?php endforeach; ?></nav>
  <?php if($flash['message']!==''): ?><p class="admin-message <?= $flash['success']?'success':'error' ?>" role="status"><?= $e($flash['message']) ?></p><?php endif; ?>
  <?php if($tab==='cases'): ?><p class="mod-notice">Assess evidence independently. A confirmed fake listing or fraud triggers an indefinite suspension for a non-deactivated, non-admin target. Three confirmed distinct missed bookings in 30 days trigger a 24-hour suspension when the account is active. A mere report never suspends a user.</p>
  <?php elseif($tab==='listings'): ?><p class="mod-notice">Verify the listing's details and ownership outside the application before approving. Holding or rejecting it prevents new public bookings; existing reservations remain in the database.</p>
  <?php else: ?><p class="mod-notice">Accept an appeal to reactivate an account, or deny it with an explanation. A timed suspension still expires unless superseded by a new decision.</p><?php endif; ?>
  <?php if(!$rows): ?><section class="admin-panel"><h2>No records on this page</h2></section><?php endif; ?>
  <?php foreach($rows as $r): ?>
  <article class="admin-panel mod-case">
    <?php if($tab==='listings'): $id=(int)$r['workspace_id'];$options=['verified'=>'Verify listing','held'=>'Hold for investigation','rejected'=>'Reject listing']; ?>
      <div><span class="mod-chip"><?= $e(ucfirst($r['verification_status'])) ?></span><h2><?= $e($r['title']) ?></h2><p><?= $e($r['address'].' · '.$r['city']) ?></p><p><?= $e($r['email']) ?> · Capacity <?= (int)$r['capacity'] ?></p><p><?= $e($r['description']) ?></p><a href="../workspace-details.php?id=<?= $id ?>">Inspect listing ↗</a><?php if($r['verification_note']): ?><p>Last decision: <?= $e($r['verification_note']) ?></p><?php endif; ?></div>
      <?php $can=(int)$r['owner_id']!==$actor; ?>
    <?php elseif($tab==='cases'): $id=(int)$r['case_id'];$options=['confirmed'=>'Confirm violation','dismissed'=>'Dismiss report'];$can=$r['state']==='open'; ?>
      <div><span class="mod-chip"><?= $e(ucfirst($r['state'])) ?></span><?php if($r['state']==='open' && (in_array($r['category'],['fraud','fake_listing'],true) || (int)$r['related_reporters']>=2)): ?><span class="mod-chip mod-amber">Priority review · <?= (int)$r['related_reporters'] ?> distinct reporter(s)</span><?php endif; ?><h2>Case #<?= $id ?> · <?= $e(ModerationService::CATEGORIES[$r['category']]) ?></h2><p>Reporter: <?= $e($r['reporter_email']) ?> · Subject: <a href="user.php?id=<?= (int)$r['target_id'] ?>"><?= $e($r['target_email']) ?></a></p><p><?= $r['booking_id']?'Booking #'.(int)$r['booking_id'].' · ':'' ?><?= $r['workspace_id']?'Workspace #'.(int)$r['workspace_id'].' · ':'' ?><?= $e($r['created_at']) ?></p><p class="mod-evidence"><?= $e($r['evidence']) ?></p><?php if($r['decision_note']): ?><p>Decision: <?= $e($r['decision_note']) ?></p><?php endif; ?></div>
    <?php else: $id=(int)$r['restriction_id'];$options=['accept'=>'Accept and reactivate','deny'=>'Deny appeal'];$can=$r['appeal_state']==='pending'&&$r['closed_epoch']===null; ?>
      <div><span class="mod-chip"><?= $e(ucfirst($r['appeal_state'])) ?></span><h2>Appeal #<?= $id ?></h2><p><a href="user.php?id=<?= (int)$r['user_id'] ?>"><?= $e($r['email']) ?></a></p><p>Restriction reason: <?= $e($r['reason']) ?></p><p class="mod-evidence"><?= $e($r['appeal_text']) ?></p><?php if($r['appeal_note']): ?><p>Decision: <?= $e($r['appeal_note']) ?></p><?php endif; ?></div>
    <?php endif; ?>
    <?php if($can): ?><form method="post" class="mod-form">
      <input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
      <label>Decision<select name="decision" required><option value="">Choose a decision</option><?php foreach($options as $key=>$label): ?><option value="<?= $e($key) ?>"><?= $e($label) ?></option><?php endforeach; ?></select></label>
      <label>Review notes<textarea name="note" rows="3" required maxlength="<?= $tab==='cases'?2000:1000 ?>" placeholder="Record verified evidence and reason."></textarea></label>
      <button class="button button-primary" type="submit">Save decision</button>
    </form><?php elseif($tab==='listings'): ?><p>Another administrator must verify your own listing.</p><?php endif; ?>
  </article>
  <?php endforeach; ?>
  <nav class="mod-tabs"><?php if($page>1): ?><a class="button button-secondary" href="?tab=<?= $tab ?>&page=<?= $page-1 ?>">Previous</a><?php endif; ?><span>Page <?= $page ?></span><?php if($next): ?><a class="button button-secondary" href="?tab=<?= $tab ?>&page=<?= $page+1 ?>">Next</a><?php endif; ?></nav>
 </section>
</main>
