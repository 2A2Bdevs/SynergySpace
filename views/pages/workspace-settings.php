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
      $weeklyByDay = array_column($settings['weekly'], null, 'day_of_week');
      $savedStart = $settings['weekly'][0]['effective_from'] ?? null;
      $effectiveFrom = max($window['today'], $savedStart ?? $window['today']);
      $previewWindow = WorkspaceSchedule::window($window['from'], 7);
      $preview = WorkspaceSchedule::effectiveDays($previewWindow, $settings['weekly'], $settings['slots']);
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
      <section class="ws-panel ws-weekly-panel" id="weekly-hours">
          <h2>Regular opening hours</h2>
          <p class="ws-muted">Set your normal weekly schedule once. It repeats every week with no end date.</p>
          <?php if ($savedStart): ?>
            <p class="ws-saved-note">Saved schedule starts <?= $e($savedStart) ?>.</p>
          <?php else: ?>
            <p class="ws-saved-note">No regular opening hours saved. Existing dated openings remain available.</p>
          <?php endif; ?>
          <form method="post" action="<?= $e($actionUrl) ?>" class="ws-form" id="weekly-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="weekly_hours">
            <div class="ws-weekly-controls">
              <label>Starting date <input class="ws-date-input" type="date" name="effective_from" min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" required value="<?= $e($effectiveFrom) ?>"></label>
              <div class="ws-actions" id="week-presets" hidden>
                <button class="ws-small-button" type="button" data-days="weekdays">Mon–Fri</button>
                <button class="ws-small-button" type="button" data-days="all">Every day</button>
                <button class="ws-small-button" type="button" data-days="none">All closed</button>
                <button class="ws-small-button" type="button" data-copy-hours>Copy Monday hours</button>
              </div>
            </div>
            <div class="ws-table-wrap ws-weekly-table">
              <table class="ws-table">
                <thead><tr><th>Day</th><th>Open?</th><th>Opens at</th><th>Closes at</th><th>Midnight</th></tr></thead>
                <tbody>
                  <?php foreach (WorkspaceSchedule::DAY_NAMES as $day => $dayName): ?>
                    <?php $row = $weeklyByDay[$day] ?? null;
                    $midnight = $row && $row['end_time'] === '24:00:00'; ?>
                    <tr data-weekday="<?= $day ?>">
                      <td><strong><?= $e($dayName) ?></strong></td>
                      <td><input type="checkbox" name="week[<?= $day ?>][open]" value="1" aria-label="<?= $e($dayName) ?> open" <?= $row ? 'checked' : '' ?>></td>
                      <td><input type="time" name="week[<?= $day ?>][start]" aria-label="<?= $e($dayName) ?> opening time" required value="<?= $e($row ? substr($row['start_time'], 0, 5) : '09:00') ?>"></td>
                      <td><input type="time" name="week[<?= $day ?>][end]" aria-label="<?= $e($dayName) ?> closing time" required value="<?= $e($row && !$midnight ? substr($row['end_time'], 0, 5) : ($midnight ? '23:59' : '17:00')) ?>"></td>
                      <td><input type="checkbox" name="week[<?= $day ?>][midnight]" value="1" aria-label="<?= $e($dayName) ?> closes at midnight" <?= $midnight ? 'checked' : '' ?>></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <p class="ws-help">Unchecked days are normally closed. Midnight means 24:00 on that date. Saving replaces the previous regular schedule; if you choose a future starting date, only special openings apply before it.</p>
            <button class="button button-primary" type="submit">Save weekly hours</button>
          </form>
        </section>
      </div>

      <div class="ws-settings-grid ws-exception-grid">
        <section class="ws-panel" id="availability">
          <h2>Add a special opening or closure</h2>
          <p class="ws-muted">Use dates only when your regular schedule changes, such as a holiday, maintenance or an extra working day.</p>
          <form method="post" action="<?= $e($actionUrl) ?>" class="ws-form">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="action" value="add_slots">
            <div class="ws-fields">
              <label class="ws-full">Exception type<select name="status" required><option value="blocked">Blocked — closed for this period</option><option value="available">Special opening — extra hours</option></select></label>
              <label>First date<input type="date" name="first_date" required min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" value="<?= $e($window['from']) ?>"></label>
              <label>Last date (optional)<input type="date" name="last_date" min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>"></label>
              <label class="ws-full ws-inline-check"><input type="checkbox" name="full_day" value="1"> Entire day (00:00–24:00)</label>
              <label>Start time<input type="time" name="start_time" required value="12:00"></label>
              <label>End time<input type="time" name="end_time" required value="13:00"></label>
            </div>
            <p class="ws-help">Leave the last date blank for one day. A closure overrides normal hours and special openings; it does not require removing regular hours. The entire-day option ignores the two time fields.</p>
            <button class="button button-primary" type="submit">Save exception</button>
          </form>
        </section>
        <section class="ws-panel ws-schedule" id="schedule">
          <div class="ws-heading ws-section-heading">
            <div><h2>Dated exceptions</h2><p><?= $e($window['from']) ?> to <?= $e($window['through']) ?></p></div>
            <form method="get" action="<?= $baseUrl ?>/workspace-settings.php" class="ws-date-filter">
              <input type="hidden" name="workspace_id" value="<?= $id ?>">
              <label>View from <input type="date" name="from" required min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" value="<?= $e($window['from']) ?>"></label>
              <button class="button button-secondary" type="submit">Show dates</button>
            </form>
          </div>
          <p class="ws-help">Previously saved dated periods are retained here. Remove an obsolete exception to use the normal schedule for that time.</p>
          <?php if (!$settings['slots']): ?>
            <p class="ws-empty-inline">No exceptions in this date range. Normal weekly hours apply.</p>
          <?php else: ?>
            <div class="ws-table-wrap">
              <table class="ws-table">
                <thead><tr><th>Date</th><th>Time</th><th>Type</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($settings['slots'] as $slot): ?>
                    <tr>
                      <td><?= $e($slot['available_date']) ?></td>
                      <td><?= $e(substr($slot['start_time'], 0, 5)) ?> – <?= $e(substr($slot['end_time'], 0, 5)) ?></td>
                      <td><span class="ws-chip <?= $slot['status'] === 'available' ? 'ws-green' : 'ws-red' ?>"><?= $slot['status'] === 'available' ? 'Extra opening' : 'Blocked' ?></span></td>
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
      </div>
      <section class="ws-panel ws-schedule">
        <h2>Effective schedule preview</h2>
        <p class="ws-muted">Next seven days from <?= $e($previewWindow['from']) ?>. Regular hours combined with any special openings or closures, in workspace local time.</p>
        <?php require __DIR__ . '/../components/workspace-effective-hours.php'; ?>
        <p class="ws-help">Scheduled open hours only. Remaining reservation capacity will be checked in Phase 6.</p>
      </section>
    <?php endif; ?>
  </div>
</main>
<script src="<?= $baseUrl ?>/assets/js/workspace-hours.js" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
