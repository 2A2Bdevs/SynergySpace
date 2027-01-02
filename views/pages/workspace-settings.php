<?php
declare(strict_types=1);

$settings = $result['settings'];
$window = $result['window'];
$calendar = $result['calendar'];
$flash = $result['flash'];
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Workspace Settings | SynergySpace';
$pageStylesheet = 'workspace-royal.css';
require __DIR__ . '/../layouts/public-header.php';
?>
<main class="roy-page">
  <div class="container roy-container">
    <a class="roy-back" href="<?= $baseUrl ?>/my-workspaces.php">← My workspaces</a>
    <?php if (!$settings): ?>
      <section class="roy-panel"><h1>Workspace not found</h1><p>This listing may not exist or you may not have permission to manage it.</p></section>
    <?php else: ?>
      <?php
      $workspace = $settings['workspace'];
      $id = (int) $workspace['workspace_id'];
      $checked = array_map('intval', array_column($settings['amenities'], 'amenity_id'));
      $actionUrl = $baseUrl . '/workspace-settings.php?workspace_id=' . $id . '&from=' . $calendar['selected'];
      $csrf = AuthSession::csrfToken();
      $weeklyByDay = array_column($settings['weekly'], null, 'day_of_week');
      $savedStart = $settings['weekly'][0]['effective_from'] ?? null;
      $effectiveFrom = max($window['today'], $savedStart ?? $window['today']);
      $days = WorkspaceSchedule::effectiveDays($window, $settings['weekly'], $settings['slots']);
      $calendarPage = $baseUrl . '/workspace-settings.php';
      $calendarIdName = 'workspace_id';
      ?>
      <section class="roy-banner">
        <div>
          <div class="roy-banner-meta"><span class="roy-status <?= $workspace['status'] === 'published' ? 'published' : '' ?>"><?= $e(ucfirst($workspace['status'])) ?></span><span><?= $e(ucfirst($workspace['workspace_type'])) ?> · <?= $e($workspace['city']) ?></span></div>
          <h1><?= $e($workspace['title']) ?></h1>
          <p>Manage facilities and opening hours. Bookings share your listing’s capacity.</p>
        </div>
        <div class="roy-actions">
          <a class="roy-btn roy-btn-light" href="<?= $baseUrl ?>/booking-requests.php?workspace_id=<?= $id ?>">Booking requests<?php if (($pendingWorkspaceCounts[$id]??0)>0): ?> <span class="booking-count"><?= $pendingWorkspaceCounts[$id] ?></span><?php endif; ?></a>
          <a class="roy-btn roy-btn-light" href="<?= $baseUrl ?>/workspace-images.php?workspace_id=<?= $id ?>">Manage photos</a>
          <a class="roy-btn roy-btn-primary" href="<?= $baseUrl ?>/workspace-details.php?id=<?= $id ?>">View listing ↗</a>
        </div>
      </section>
      <nav class="roy-section-nav" aria-label="Workspace settings sections">
        <a href="#weekly-hours">Regular hours</a>
        <a href="#amenities">Amenities</a>
        <a href="#calendar">Calendar &amp; exceptions</a>
      </nav>
      <?php if (!empty($flash['message'])): ?>
        <p role="status" class="roy-flash <?= !empty($flash['success']) ? 'success' : 'error' ?>"><?= $e($flash['message']) ?></p>
      <?php endif; ?>

      <section class="roy-panel roy-settings-panel">
        <div class="roy-settings-columns">
          <div id="weekly-hours" class="roy-weekly-column">
            <div class="roy-section-title">
              <div><h2>Regular opening hours</h2><p>Repeat every week from your chosen starting date.</p></div>
              <?php if ($savedStart): ?><span class="roy-tag roy-green">Saved</span><?php endif; ?>
            </div>
            <form method="post" action="<?= $e($actionUrl) ?>" class="roy-form" id="weekly-form">
              <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
              <input type="hidden" name="action" value="weekly_hours">
              <div class="roy-week-control">
                <label class="roy-field">Starting date
                  <input type="date" data-royal-date name="effective_from" min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" required value="<?= $e($effectiveFrom) ?>">
                </label>
                <?php if ($savedStart): ?><small class="roy-muted">Current schedule from <?= $e(WorkspaceSchedule::date($savedStart)->format('M j, Y')) ?></small><?php endif; ?>
              </div>
              <div class="roy-presets" id="week-presets" hidden>
                <button type="button" data-days="weekdays">Mon–Fri</button>
                <button type="button" data-days="all">Every day</button>
                <button type="button" data-days="none">All closed</button>
                <button type="button" data-copy-hours>Copy Monday</button>
              </div>
              <div class="roy-table-scroll">
                <table class="roy-week-table">
                  <thead><tr><th>Day</th><th>Open</th><th>Opens at</th><th>Closes at</th><th>24:00</th></tr></thead>
                  <tbody>
                    <?php foreach (WorkspaceSchedule::DAY_NAMES as $day => $dayName): ?>
                      <?php $row = $weeklyByDay[$day] ?? null; $midnight = $row && $row['end_time'] === '24:00:00'; ?>
                      <tr data-weekday="<?= $day ?>" class="<?= $row ? '' : 'roy-row-closed' ?>">
                        <td><strong><?= $e($dayName) ?></strong></td>
                        <td><label class="roy-switch"><input type="checkbox" name="week[<?= $day ?>][open]" value="1" aria-label="<?= $e($dayName) ?> open" <?= $row ? 'checked' : '' ?>><span aria-hidden="true"></span></label></td>
                        <td><input type="time" name="week[<?= $day ?>][start]" aria-label="<?= $e($dayName) ?> opening time" required value="<?= $e($row ? substr($row['start_time'], 0, 5) : '09:00') ?>"></td>
                        <td><input type="time" name="week[<?= $day ?>][end]" aria-label="<?= $e($dayName) ?> closing time" required value="<?= $e($row && !$midnight ? substr($row['end_time'], 0, 5) : ($midnight ? '23:59' : '17:00')) ?>"></td>
                        <td><input type="checkbox" name="week[<?= $day ?>][midnight]" value="1" aria-label="<?= $e($dayName) ?> closes at midnight" <?= $midnight ? 'checked' : '' ?>></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <p class="roy-help">Closed weekdays have no regular hours. Select 24:00 to close at midnight. Saving replaces the existing weekly schedule; before a future start date, only special openings apply.</p>
              <button class="roy-btn roy-btn-primary" type="submit">Save weekly hours</button>
            </form>
          </div>
          <div id="amenities" class="roy-amenity-column">
            <div class="roy-section-title"><div><h2>Amenities</h2><p>Facilities included in this listing.</p></div><span class="roy-tag roy-neutral" data-amenity-count aria-live="polite"><?= count($checked) ?> selected</span></div>
            <?php if (!$settings['catalog']): ?>
              <p class="roy-empty">The amenity catalog is empty.</p>
            <?php else: ?>
              <form method="post" action="<?= $e($actionUrl) ?>" class="roy-form" id="amenities-form">
                <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                <input type="hidden" name="action" value="amenities">
                <div class="roy-amenity-grid">
                  <?php foreach ($settings['catalog'] as $amenity): ?>
                    <?php $aid = (int) $amenity['amenity_id']; ?>
                    <label class="roy-amenity-card">
                      <input type="checkbox" name="amenity_ids[]" value="<?= $aid ?>" <?= in_array($aid, $checked, true) ? 'checked' : '' ?>>
                      <span><strong><?= $e($amenity['amenity_name']) ?></strong><small><?= $e($amenity['description'] ?? '') ?></small></span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <button class="roy-btn roy-btn-primary" type="submit">Save amenities</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section class="roy-panel roy-calendar-panel" id="calendar">
        <div class="roy-section-title roy-calendar-title"><div><h2>Calendar &amp; exceptions</h2><p>Select a date to view its actual scheduled opening hours or add a special change.</p></div></div>
        <div class="roy-calendar-columns">
          <div class="roy-calendar-side">
            <?php require __DIR__ . '/../components/workspace-month-calendar.php'; ?>
            <?php require __DIR__ . '/../components/workspace-selected-day.php'; ?>
          </div>
          <div class="roy-exception-side">
            <h3>Change a particular date</h3>
            <p class="roy-muted">Closures override regular hours and special openings.</p>
            <form method="post" action="<?= $e($actionUrl) ?>" class="roy-form" id="exception-form">
              <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
              <input type="hidden" name="action" value="add_slots">
              <fieldset class="roy-type-field"><legend>Exception type</legend>
                <div class="roy-choice-group">
                  <label><input type="radio" name="status" value="blocked" checked><span>Block hours</span></label>
                  <label><input type="radio" name="status" value="available"><span>Special opening</span></label>
                </div>
              </fieldset>
              <div class="roy-fields">
                <label class="roy-field">First date<input type="date" data-royal-date name="first_date" required min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>" value="<?= $e($calendar['selected']) ?>"></label>
                <label class="roy-field"><span>Last date <small>(optional)</small></span><input type="date" data-royal-date name="last_date" min="<?= $e($window['today']) ?>" max="<?= $e($window['latest']) ?>"></label>
              </div>
              <label class="roy-check-line"><input type="checkbox" name="full_day" value="1"><span>Entire day <small>00:00 – 24:00</small></span></label>
              <div class="roy-fields" id="exception-times">
                <label class="roy-field">Start time<input type="time" name="start_time" required value="12:00"></label>
                <label class="roy-field">End time<input type="time" name="end_time" required value="13:00"></label>
              </div>
              <p class="roy-help">Leave the last date blank for one day. Up to 31 consecutive dates per exception.</p>
              <button class="roy-btn roy-btn-primary" type="submit">Save exception</button>
            </form>
          </div>
        </div>

        <div class="roy-exception-list">
          <div class="roy-section-title"><div><h3>Saved exceptions</h3><p><?= $e($calendar['label']) ?></p></div><span class="roy-tag roy-neutral"><?= count($settings['slots']) ?> periods</span></div>
          <?php if (!$settings['slots']): ?>
            <div class="roy-empty">No special dates this month. Regular opening hours apply.</div>
          <?php else: ?>
            <div class="roy-table-scroll"><table class="roy-table">
              <thead><tr><th>Date</th><th>Hours</th><th>Exception</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($settings['slots'] as $slot): ?>
                  <tr>
                    <td><?= $e(WorkspaceSchedule::date($slot['available_date'])->format('D, M j, Y')) ?></td>
                    <td><?= $e(substr($slot['start_time'], 0, 5)) ?> – <?= $e(substr($slot['end_time'], 0, 5)) ?></td>
                    <td><span class="roy-tag <?= $slot['status'] === 'available' ? 'roy-green' : 'roy-red' ?>"><?= $slot['status'] === 'available' ? 'Special opening' : 'Blocked' ?></span></td>
                    <td><form method="post" action="<?= $e($actionUrl) ?>">
                      <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                      <input type="hidden" name="action" value="remove_slot">
                      <input type="hidden" name="slot_id" value="<?= (int) $slot['availability_id'] ?>">
                      <button class="roy-btn roy-btn-danger roy-small" type="submit">Remove</button>
                    </form></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
          <?php endif; ?>
          <p class="roy-help">Scheduled hours are not a reservation; availability by remaining capacity will be added with bookings.</p>
        </div>
      </section>
    <?php endif; ?>
  </div>
</main>
<script src="<?= $baseUrl ?>/assets/js/workspace-royal.js?v=1" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
