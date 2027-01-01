<?php
declare(strict_types=1);

$workspace = $result['workspace'] ?? null;
$amenities = $result['amenities'] ?? [];
$slots = $result['slots'] ?? [];
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageTitle = $workspace ? $workspace['title'] . ' | SynergySpace' : 'Workspace Details | SynergySpace';
$pageStylesheet = 'workspace.css';
require __DIR__ . '/../layouts/public-header.php';
?>
<main class="ws-page">
  <div class="container ws-container">
    <a class="ws-link ws-back" href="<?= $baseUrl ?>/workspaces.php">← Explore workspaces</a>
    <?php if (!$workspace): ?>
      <section class="ws-panel"><h1>Workspace not found</h1><p><?= $e($result['message'] ?? '') ?></p></section>
    <?php else: ?>
      <?php $id = (int) $workspace['workspace_id']; ?>
      <div class="ws-heading">
        <div>
          <h1><?= $e($workspace['title']) ?></h1>
          <p><?= $e($workspace['address']) ?> · <?= $e($workspace['city']) ?></p>
        </div>
        <?php if ($viewer && (int) $viewer['user_id'] === (int) $workspace['owner_id']): ?>
          <a class="button button-primary" href="<?= $baseUrl ?>/workspace-settings.php?workspace_id=<?= $id ?>">Manage listing</a>
        <?php endif; ?>
      </div>
      <?php if ($images): ?>
        <div class="ws-gallery">
          <?php foreach ($images as $index => $path): ?>
            <a href="<?= $baseUrl ?>/<?= $e($path) ?>" target="_blank" rel="noopener noreferrer" class="<?= $index === 0 ? 'ws-cover' : '' ?>">
              <img src="<?= $baseUrl ?>/<?= $e($path) ?>" alt="<?= $e($workspace['title']) ?> — photo <?= $index + 1 ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="ws-detail-grid">
        <div class="ws-stack">
          <section class="ws-panel">
            <h2>About this space</h2>
            <p class="ws-body-copy"><?= nl2br($e($workspace['description'])) ?></p>
            <div class="ws-facts">
              <div><span>Workspace type</span><strong><?= $e(ucfirst($workspace['workspace_type'])) ?></strong></div>
              <div><span>Capacity</span><strong><?= (int) $workspace['capacity'] ?> people</strong></div>
              <div><span>Owner</span><strong><?= $e($workspace['owner_name']) ?></strong></div>
            </div>
          </section>
          <section class="ws-panel">
            <h2>Amenities</h2>
            <?php if (!$amenities): ?>
              <p class="ws-muted">Amenities have not been specified.</p>
            <?php else: ?>
              <ul class="ws-amenities">
                <?php foreach ($amenities as $amenity): ?>
                  <li><span aria-hidden="true">✓</span> <?= $e($amenity['amenity_name']) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>
          <section class="ws-panel ws-schedule">
            <div class="ws-heading ws-section-heading">
              <div><h2>Scheduled availability</h2><p>Workspace local time · <?= $e($window['from']) ?> to <?= $e($window['through']) ?></p></div>
              <form method="get" action="<?= $baseUrl ?>/workspace-details.php" class="ws-date-filter">
                <input type="hidden" name="id" value="<?= $id ?>">
                <label>View from <input type="date" name="from" min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" required value="<?= $e($window['from']) ?>"></label>
                <button class="button button-secondary" type="submit">Show dates</button>
              </form>
            </div>
            <?php if (!$slots): ?>
              <p class="ws-empty-inline">No hours have been listed for these dates.</p>
            <?php else: ?>
              <div class="ws-table-wrap">
                <table class="ws-table">
                  <thead><tr><th>Date</th><th>Hours</th><th>Status</th></tr></thead>
                  <tbody>
                  <?php foreach ($slots as $slot): ?>
                    <tr><td><?= $e($slot['available_date']) ?></td>
                    <td><?= $e(substr($slot['start_time'], 0, 5)) ?> – <?= $e(substr($slot['end_time'], 0, 5)) ?></td>
                    <td><span class="ws-chip <?= $slot['status'] === 'available' ? 'ws-green' : 'ws-neutral' ?>"><?= $slot['status'] === 'available' ? 'Scheduled open' : 'Blocked' ?></span></td></tr>
                  <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
            <p class="ws-help">These are the owner's scheduled hours, not a confirmed reservation or a live capacity check. Online booking is not enabled yet.</p>
          </section>
        </div>
        <aside class="ws-stack">
          <section class="ws-panel">
            <h2>Rates</h2>
            <dl class="ws-rates">
              <?php foreach (['hourly_rate' => 'Per hour', 'daily_rate' => 'Per day', 'monthly_rate' => 'Per month'] as $key => $label): ?>
                <?php if ($workspace[$key] !== null): ?>
                  <div><dt><?= $label ?></dt><dd><?= $e($workspace[$key]) ?></dd></div>
                <?php endif; ?>
              <?php endforeach; ?>
            </dl>
          </section>
          <section class="ws-panel">
            <h2>Location</h2>
            <p class="ws-body-copy"><?= $e($workspace['address']) ?><br><?= $e($workspace['city']) ?></p>
            <?php if ($workspace['latitude'] !== null && $workspace['longitude'] !== null):
              $lat = rawurlencode((string) $workspace['latitude']);
              $lon = rawurlencode((string) $workspace['longitude']);
              $url = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lon}#map=16/{$lat}/{$lon}";
            ?>
              <a class="ws-link" href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer">View on OpenStreetMap ↗</a>
            <?php endif; ?>
          </section>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
