<?php
declare(strict_types=1);

$settings = $result['settings'];
$window = $result['window'];
$flash = $result['flash'];
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Workspace Settings | SynergySpace';
$pageStylesheet = 'workspace.css';
require __DIR__ . '/../layouts/public-header.php';
?>
<main class="ws-page">
  <div class="container ws-container">
    <a class="ws-link ws-back" href="<?= $baseUrl ?>/my-workspaces.php">← My workspaces</a>
    <?php if (!$settings): ?>
      <section class="ws-panel"><h1>Workspace not found</h1><p>This listing may no longer exist or you may not have permission to manage it.</p></section>
    <?php else: ?>
      <?php
      $workspace = $settings['workspace'];
      $id = (int) $workspace['workspace_id'];
      $checked = array_map('intval', array_column($settings['amenities'], 'amenity_id'));
      $actionUrl = $baseUrl . '/workspace-settings.php?workspace_id=' . $id . '&from=' . $window['from'];
      $csrf = AuthSession::csrfToken();
      ?>
      <div class="ws-heading">
        <div>
          <h1><?= $e($workspace['title']) ?></h1>
          <p><?= $e(ucfirst($workspace['workspace_type'])) ?> · <?= $e($workspace['city']) ?> · <?= $e(ucfirst($workspace['status'])) ?></p>
        </div>
        <div class="ws-actions">
          <a class="button button-secondary" href="<?= $baseUrl ?>/workspace-images.php?workspace_id=<?= $id ?>">Manage photos</a>
          <a class="button button-primary" href="<?= $baseUrl ?>/workspace-details.php?id=<?= $id ?>">View listing ↗</a>
        </div>
      </div>
      <?php if (!empty($flash['message'])): ?>
        <div role="status" class="ws-alert <?= !empty($flash['success']) ? 'ws-green' : 'ws-red' ?>"><?= $e($flash['message']) ?></div>
      <?php endif; ?>
      <div class="ws-settings-grid">
        <section class="ws-panel" id="amenities">
          <h2>Amenities</h2>
          <p class="ws-muted">Select the facilities visitors can use.</p>
          <?php if (!$settings['catalog']): ?>
            <p class="ws-alert ws-neutral">The amenity catalog is empty. Ask the administrator to populate the amenities table.</p>
          <?php else: ?>
            <form method="post" action="<?= $e($actionUrl) ?>" class="ws-form">
              <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
              <input type="hidden" name="action" value="amenities">
              <div class="ws-check-grid">
                <?php foreach ($settings['catalog'] as $amenity): ?>
                  <?php $aid = (int) $amenity['amenity_id']; ?>
                  <label class="ws-check">
                    <input type="checkbox" name="amenity_ids[]" value="<?= $aid ?>" <?= in_array($aid, $checked, true) ? 'checked' : '' ?>>
                    <span><strong><?= $e($amenity['amenity_name']) ?></strong><small><?= $e($amenity['description'] ?? '') ?></small></span>
                  </label>
                <?php endforeach; ?>
              </div>
              <button class="button button-primary" type="submit">Save amenities</button>
            </form>
          <?php endif; ?>
        </section>
        <section class="ws-panel" id="availability">
          <h2>Add availability</h2>
          <p class="ws-muted">Set hours for a date or repeat the same hours on consecutive dates (up to 31 days). All times are local to the workspace.</p>
          <form method="post" action="<?= $e($actionUrl) ?>" class="ws-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="add_slots">
            <div class="ws-fields">
              <label>First date<input type="date" name="first_date" required min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" value="<?= $e($window['from']) ?>"></label>
              <label>Last date (optional)<input type="date" name="last_date" min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>"></label>
              <label>Start time<input type="time" name="start_time" required value="09:00"></label>
              <label>End time<input type="time" name="end_time" required value="17:00"></label>
              <label class="ws-full">Period type<select name="status" required><option value="available">Available</option><option value="blocked">Blocked</option></select></label>
            </div>
            <p class="ws-help">Periods cannot overlap. To block part of a listed period, remove that period first and add separate non-overlapping intervals. Unlisted hours are not offered for booking.</p>
            <button class="button button-primary" type="submit">Add time slots</button>
          </form>
        </section>
      </div>
      <section class="ws-panel ws-schedule" id="schedule">
        <div class="ws-heading ws-section-heading">
          <div><h2>Scheduled hours</h2><p><?= $e($window['from']) ?> to <?= $e($window['through']) ?> · Workspace local time</p></div>
          <form method="get" action="<?= $baseUrl ?>/workspace-settings.php" class="ws-date-filter">
            <input type="hidden" name="workspace_id" value="<?= $id ?>">
            <label>View from <input type="date" name="from" required min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" value="<?= $e($window['from']) ?>"></label>
            <button class="button button-secondary" type="submit">Show dates</button>
          </form>
        </div>
        <?php if (!$settings['slots']): ?>
          <p class="ws-empty-inline">No time slots in this date range. Add hours using the form above.</p>
        <?php else: ?>
          <div class="ws-table-wrap">
            <table class="ws-table">
              <thead><tr><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($settings['slots'] as $slot): ?>
                  <tr>
                    <td><?= $e($slot['available_date']) ?></td>
                    <td><?= $e(substr($slot['start_time'], 0, 5)) ?> – <?= $e(substr($slot['end_time'], 0, 5)) ?></td>
                    <td><span class="ws-chip <?= $slot['status'] === 'available' ? 'ws-green' : 'ws-neutral' ?>"><?= $e(ucfirst($slot['status'])) ?></span></td>
                    <td>
                      <form method="post" action="<?= $e($actionUrl) ?>">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="action" value="remove_slot">
                        <input type="hidden" name="slot_id" value="<?= (int) $slot['availability_id'] ?>">
                        <button class="ws-remove" type="submit">Remove</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
