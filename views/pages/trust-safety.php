<?php $e=static fn(mixed $v):string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); ?>
<main class="roy-page"><div class="container roy-container mod-wrap">
  <section class="roy-banner"><div><h1>Trust &amp; safety</h1><p>Report concerns, review your account standing and track your reports.</p></div><a class="roy-btn roy-btn-light" href="<?= $baseUrl ?>/workspaces.php">Explore spaces</a></section>
  <?php if($flash['message']!==''): ?><p class="roy-flash <?= $flash['success']?'success':'error' ?>" role="status"><?= $e($flash['message']) ?></p><?php endif; ?>
  <?php if($error!==''): ?><p class="roy-flash error"><?= $e($error) ?></p><?php endif; ?>
  <div class="mod-grid">
    <section class="roy-panel"><h2>Account standing</h2><span class="mod-chip <?= $warnings?'mod-amber':'mod-green' ?>"><?= $warnings?'Warning history':'No confirmed missed bookings' ?></span>
      <p><strong><?= $warnings ?></strong> confirmed missed bookings in the last 30 days (by review date).</p>
      <p>First incident: warning. Second: final warning. Third or more: 24-hour suspension. Reports do not count until reviewed.</p>
    </section>
    <section class="roy-panel"><h2>Report a concern</h2>
      <?php if($context): ?>
        <p>Related to <?= $e($context['title']) ?><?= $context['booking']?' · Booking #'.(int)$context['booking']:'' ?>.</p>
        <form method="post" class="mod-form">
          <input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>">
          <input type="hidden" name="action" value="report"><input type="hidden" name="workspace_id" value="<?= (int)$context['workspace'] ?>"><input type="hidden" name="booking_id" value="<?= (int)$context['booking'] ?>">
          <label>Reason<select name="category" required>
            <?php foreach(ModerationService::CATEGORIES as $key=>$label): if($key==='no_show' && (!$context['completed'] || $actor!==$context['owner'])) continue; if($key==='fake_listing' && $context['target']!==$context['owner']) continue; ?>
            <option value="<?= $e($key) ?>"><?= $e($label) ?></option><?php endforeach; ?>
          </select></label>
          <label>What happened?<textarea name="evidence" rows="5" maxlength="2000" required placeholder="Describe what you observed, including booking details and evidence you can provide. Do not include passwords or payment card details."></textarea></label>
          <button class="roy-btn roy-btn-primary" type="submit">Send report</button>
        </form>
      <?php else: ?><p>Open a workspace listing or a booking and choose “Report a concern”. Reports are confidential to administrators; an allegation alone cannot suspend a member.</p><a class="roy-btn roy-btn-outline" href="<?= $baseUrl ?>/my-bookings.php">My bookings</a><?php endif; ?>
    </section>
  </div>
  <section class="roy-panel"><h2>My reports</h2><?php if(!$reports): ?><p>No reports submitted.</p><?php else: ?><div class="mod-table"><table><thead><tr><th>Case</th><th>Category</th><th>Status</th><th>Submitted</th></tr></thead><tbody><?php foreach($reports as $r): ?><tr><td>#<?= (int)$r['case_id'] ?></td><td><?= $e(ModerationService::CATEGORIES[$r['category']]) ?></td><td><span class="mod-chip"><?= $e(ucfirst($r['state'])) ?></span></td><td><?= $e($r['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</div></main>
