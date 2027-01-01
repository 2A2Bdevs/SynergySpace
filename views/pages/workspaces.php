<?php
declare(strict_types=1);

$workspaces = $result['workspaces'] ?? [];
$city = is_string($_GET['city'] ?? null) ? $_GET['city'] : '';
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Explore Workspaces | SynergySpace';
$pageStylesheet = 'workspace.css';
require __DIR__ . '/../layouts/public-header.php';
?>
<main class="ws-page">
  <div class="container ws-container">
    <div class="ws-heading">
      <div><h1>Explore workspaces</h1><p>Find the right place to work and collaborate.</p></div>
      <?php if ($isLoggedIn): ?><a class="button button-secondary" href="<?= $baseUrl ?>/my-workspaces.php">My workspaces</a><?php endif; ?>
    </div>
    <form class="ws-search ws-panel" method="get" action="<?= $baseUrl ?>/workspaces.php">
      <label class="sr-only" for="ws-city">City or location</label>
      <input id="ws-city" name="city" type="search" placeholder="Search by city" value="<?= $e($city) ?>">
      <button type="submit" class="button button-primary">Search</button>
    </form>
    <?php if (!$workspaces): ?>
      <section class="ws-panel ws-empty"><h2>No matching workspaces</h2><p>Try a different city.</p></section>
    <?php else: ?>
      <div class="ws-list">
      <?php foreach ($workspaces as $workspace): ?>
        <article class="ws-panel ws-listing">
          <span class="ws-chip ws-neutral"><?= $e(ucfirst($workspace['workspace_type'])) ?></span>
          <h2><?= $e($workspace['title']) ?></h2>
          <p class="ws-muted"><?= $e($workspace['city']) ?> · Capacity <?= (int) $workspace['capacity'] ?></p>
          <p class="ws-description"><?= $e($workspace['description']) ?></p>
          <p class="ws-muted">Hosted by <?= $e($workspace['owner_name']) ?></p>
          <?php if ($workspace['hourly_rate'] !== null): ?><p><strong><?= $e($workspace['hourly_rate']) ?></strong> / hour / person</p><?php elseif ($workspace['daily_rate'] !== null): ?><p><strong><?= $e($workspace['daily_rate']) ?></strong> / day / person</p><?php endif; ?>
          <a class="button button-primary" href="<?= $baseUrl ?>/workspace-details.php?id=<?= (int) $workspace['workspace_id'] ?>">View details</a>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
