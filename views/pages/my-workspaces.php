<?php
declare(strict_types=1);

$pageTitle = 'My Workspaces | SynergySpace';
$pageStylesheet = 'workspace.css';
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
require __DIR__ . '/../layouts/public-header.php';
?>
<main class="ws-page">
  <div class="container ws-container">
    <div class="ws-heading">
      <div><h1>My workspaces</h1><p>Manage your listings, photos, amenities and operating hours.</p></div>
      <div class="ws-actions"><a class="button button-secondary" href="<?= $baseUrl ?>/booking-requests.php">Booking requests<?php if ($pendingOwnerCount>0): ?> <span class="booking-count"><?= $pendingOwnerCount ?></span><?php endif; ?></a><a class="button button-primary" href="<?= $baseUrl ?>/create-workspace.php">+ Create workspace</a></div>
    </div>
    <?php if ($pendingOwnerCount>0): ?>
      <div class="booking-owner-alert" role="status">
        <div><strong><?= $pendingOwnerCount ?> pending booking <?= $pendingOwnerCount===1?'request':'requests' ?></strong><p>Review requests before their 30-minute automatic approval deadline.</p></div>
        <a class="button button-primary" href="<?= $baseUrl ?>/booking-requests.php?status=pending">Review requests</a>
      </div>
    <?php endif; ?>
    <?php if (!$workspaces): ?>
      <section class="ws-panel ws-empty">
        <h2>No workspaces yet</h2>
        <p>Create your first listing to start sharing a workspace.</p>
        <a class="button button-primary" href="<?= $baseUrl ?>/create-workspace.php">Create a listing</a>
      </section>
    <?php else: ?>
      <div class="ws-list">
        <?php foreach ($workspaces as $workspace): ?>
          <?php $id = (int) $workspace['workspace_id']; $pendingHere=$pendingWorkspaceCounts[$id]??0; ?>
          <article class="ws-panel ws-listing">
            <span class="ws-chip <?= $workspace['status'] === 'published' ? 'ws-green' : 'ws-neutral' ?>"><?= $e(ucfirst($workspace['status'])) ?></span>
            <h2><?= $e($workspace['title']) ?></h2>
            <p><strong>Verification: <?= $e(ucfirst($workspace['verification_status'])) ?></strong><?php if($workspace['verification_note']): ?> · <?= $e($workspace['verification_note']) ?><?php endif; ?></p>
            <?php if($workspace['status']!=='published' || $workspace['verification_status']==='rejected'): ?>
              <?php if($workspace['verification_status']!=='held'): ?><form method="post" action="<?= $baseUrl ?>/trust-safety.php"><input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>"><input type="hidden" name="action" value="submit_listing"><input type="hidden" name="workspace_id" value="<?= $id ?>"><button class="button button-secondary" type="submit">Submit for review</button></form><?php endif; ?>
            <?php endif; ?>
            <p class="ws-muted"><?= $e(ucfirst($workspace['workspace_type'])) ?> · <?= $e($workspace['city']) ?> · Capacity <?= (int) $workspace['capacity'] ?></p>
            <p class="ws-description"><?= $e($workspace['description']) ?></p>
            <div class="ws-actions">
              <a class="button button-primary" href="<?= $baseUrl ?>/workspace-settings.php?workspace_id=<?= $id ?>">Manage amenities &amp; hours</a>
              <a class="button button-secondary" href="<?= $baseUrl ?>/booking-requests.php?workspace_id=<?= $id ?>">Booking requests<?php if ($pendingHere>0): ?> <span class="booking-count"><?= $pendingHere ?></span><?php endif; ?></a>
              <a class="button button-secondary" href="<?= $baseUrl ?>/workspace-images.php?workspace_id=<?= $id ?>">Photos</a>
              <a class="ws-link" href="<?= $baseUrl ?>/workspace-details.php?id=<?= $id ?>">View listing ↗</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
