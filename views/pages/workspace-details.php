<?php
declare(strict_types=1);

$workspace = $result['workspace'] ?? null;
$amenities = $result['amenities'] ?? [];
$weekly = $result['weekly'] ?? [];
$days = $result['effective_days'] ?? [];
$e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pageTitle = $workspace ? $workspace['title'] . ' | SynergySpace' : 'Workspace Details | SynergySpace';
$pageStylesheet = 'workspace-royal.css';
$bookingStyles = true;
$bookingCalendar = true;
require __DIR__ . '/../layouts/public-header.php';
?>
<main class="roy-page roy-public">
  <div class="container roy-container">
    <a class="roy-back" href="<?= $baseUrl ?>/workspaces.php">← Explore workspaces</a>
    <?php if (!$workspace): ?>
      <section class="roy-panel"><h1>Workspace not found</h1><p><?= $e($result['message'] ?? '') ?></p></section>
    <?php else: ?>
      <?php
      $id = (int) $workspace['workspace_id'];
      $calendarPage = $baseUrl . '/workspace-details.php';
      $calendarIdName = 'id';
      $weeklyByDay = array_column($weekly, null, 'day_of_week');
      ?>
      <div class="roy-public-heading">
        <div>
          <div class="roy-meta"><?= $e(ucfirst($workspace['workspace_type'])) ?> <span>·</span> <?= $e($workspace['city']) ?></div>
          <h1><?= $e($workspace['title']) ?></h1>
          <p><strong><?= $workspace['verification_status']==='verified'?'Verified listing':$e(ucfirst($workspace['verification_status']).' review status') ?></strong></p>
          <p><?= $e($workspace['address']) ?> · <?= (int) $workspace['capacity'] ?> people</p>
        </div>
        <?php if ($viewer && (int) $viewer['user_id'] === (int) $workspace['owner_id']): ?>
          <a class="roy-btn roy-btn-primary" href="<?= $baseUrl ?>/workspace-settings.php?workspace_id=<?= $id ?>">Manage listing</a>
        <?php elseif($viewer && $workspace['verification_status']==='verified' && $workspace['owner_status']==='active'): ?>
          <a class="roy-btn roy-btn-outline roy-small" href="<?= $baseUrl ?>/trust-safety.php?workspace_id=<?= $id ?>">Report listing</a>
        <?php endif; ?>
      </div>

      <section class="roy-panel roy-property-panel">
        <div class="roy-property-grid">
          <div class="roy-media">
            <?php if ($images): ?>
              <a id="roy-cover-link" class="roy-cover" href="<?= $baseUrl ?>/<?= $e($images[0]) ?>" target="_blank" rel="noopener noreferrer">
                <img id="roy-cover-image" src="<?= $baseUrl ?>/<?= $e($images[0]) ?>" alt="<?= $e($workspace['title']) ?> — workspace photo 1">
                <span class="roy-photo-count"><?= count($images) ?> <?= count($images) === 1 ? 'photo' : 'photos' ?> · View full image ↗</span>
              </a>
              <?php if (count($images) > 1): ?>
                <div class="roy-thumbnails" aria-label="Workspace photos">
                  <?php foreach ($images as $index => $path): ?>
                    <a class="<?= $index === 0 ? 'active' : '' ?>" data-gallery-photo href="<?= $baseUrl ?>/<?= $e($path) ?>" target="_blank" rel="noopener noreferrer" aria-label="View photo <?= $index + 1 ?>" <?= $index === 0 ? 'aria-current="true"' : '' ?>>
                      <img src="<?= $baseUrl ?>/<?= $e($path) ?>" alt="Workspace photo <?= $index + 1 ?>" loading="lazy">
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            <?php else: ?>
              <div class="roy-no-photo"><p>No photos uploaded yet</p></div>
            <?php endif; ?>
          </div>
          <aside class="roy-property-summary">
            <div class="roy-summary-head"><span class="roy-kicker">Hosted by</span><h2><?= $e($workspace['owner_name']) ?></h2></div>
            <div class="roy-facts"><div><small>Space type</small><strong><?= $e(ucfirst($workspace['workspace_type'])) ?></strong></div><div><small>Capacity</small><strong><?= (int) $workspace['capacity'] ?> people</strong></div></div>
            <div class="roy-rate-section">
              <h3>Workspace rates</h3>
              <dl class="roy-price-list">
                <?php foreach (['hourly_rate' => 'Per hour / person', 'daily_rate' => 'Per day / person', 'monthly_rate' => 'Per month (not bookable yet)'] as $key => $label): ?>
                  <?php if ($workspace[$key] !== null): ?><div><dt><?= $label ?></dt><dd><?= $e($workspace[$key]) ?></dd></div><?php endif; ?>
                <?php endforeach; ?>
              </dl>
            </div>
            <div class="roy-location">
              <h3>Location</h3><p><?= $e($workspace['address']) ?> · <?= $e($workspace['city']) ?></p>
              <?php if ($workspace['latitude'] !== null && $workspace['longitude'] !== null):
                $lat = rawurlencode((string) $workspace['latitude']); $lon = rawurlencode((string) $workspace['longitude']);
                $url = "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lon}#map=16/{$lat}/{$lon}";
              ?>
                <a class="roy-link" href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer">Open map ↗</a>
              <?php endif; ?>
            </div>
            <a class="roy-btn roy-btn-primary roy-wide" href="#calendar">View availability ↓</a>
          </aside>
        </div>
        <div class="roy-about-grid">
          <section><h2>About this space</h2><p class="roy-description"><?= nl2br($e($workspace['description'])) ?></p></section>
          <section><h2>Amenities</h2>
            <?php if (!$amenities): ?><p class="roy-muted">Amenities have not been specified.</p>
            <?php else: ?><ul class="roy-amenity-list">
              <?php foreach ($amenities as $amenity): ?><li><span aria-hidden="true">✓</span><?= $e($amenity['amenity_name']) ?></li><?php endforeach; ?>
            </ul><?php endif; ?>
          </section>
        </div>
      </section>

      <section class="roy-panel roy-calendar-panel" id="calendar">
        <div class="roy-section-title roy-calendar-title"><div><h2>Availability</h2><p>Choose a date to see opening hours and remaining places.</p></div></div>
        <div class="roy-calendar-columns roy-public-calendar">
          <div class="roy-calendar-side"><?php require __DIR__ . '/../components/workspace-month-calendar.php'; ?></div>
          <div class="roy-calendar-detail">
            <?php require __DIR__ . '/../components/workspace-selected-day.php'; ?>
            <div class="booking-availability">
              <h3>Remaining places</h3>
              <?php if (!empty($selectedDay['minimum_party'])): ?><p class="roy-help">Minimum group: <?= (int)$selectedDay['minimum_party'] ?>. Reservations 30+ calendar days ahead require at least one-third of capacity, rounded up.</p><?php endif; ?>
              <?php if (!empty($selectedDay['capacity_segments'])): ?>
                <ul class="booking-segments">
                  <?php foreach ($selectedDay['capacity_segments'] as $part): ?>
                    <li><span><?= $e((substr($part['start_time'],-2)==='00'?substr($part['start_time'],0,5):$part['start_time']).' – '.(substr($part['end_time'],-2)==='00'?substr($part['end_time'],0,5):$part['end_time'])) ?></span><span class="roy-tag <?= $part['remaining']>0?'roy-green':'roy-red' ?>"><?= $part['remaining']>0?(int)$part['remaining'].' left':'Full' ?></span></li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?><p class="roy-muted">No upcoming scheduled hours on this date.</p><?php endif; ?>
              <?php if ($viewer && (int)$viewer['user_id']===(int)$workspace['owner_id']): ?>
                <a class="roy-btn roy-btn-primary roy-wide" href="<?= $baseUrl ?>/booking-requests.php?workspace_id=<?= $id ?>">Manage booking requests</a>
              <?php elseif (!empty($selectedDay['bookable'])): ?>
                <a class="roy-btn roy-btn-primary roy-wide" href="<?= $baseUrl ?>/booking.php?workspace_id=<?= $id ?>&amp;date=<?= $e($calendar['selected']) ?>"><?= $viewer?'Request booking →':'Log in to book →' ?></a>
              <?php else: ?><p class="roy-help"><?= empty($bookingAccepting)?'This listing is not currently accepting booking requests.':'No bookable period on this date. Select another date.' ?></p><?php endif; ?>
            </div>
            <div class="roy-regular-summary">
              <h3>Regular opening hours</h3>
              <?php if (!$weekly): ?><p class="roy-muted">No regular hours specified. Check the calendar for special openings.</p>
              <?php else: ?>
                <p class="roy-help">From <?= $e(WorkspaceSchedule::date($weekly[0]['effective_from'])->format('M j, Y')) ?></p>
                <dl class="roy-week-summary">
                  <?php foreach (WorkspaceSchedule::DAY_NAMES as $day => $dayName): ?>
                    <?php $row = $weeklyByDay[$day] ?? null; ?>
                    <div><dt><?= $e($dayName) ?></dt><dd class="<?= $row ? '' : 'roy-muted' ?>"><?= $row ? $e(substr($row['start_time'], 0, 5) . ' – ' . substr($row['end_time'], 0, 5)) : 'Closed' ?></dd></div>
                  <?php endforeach; ?>
                </dl>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="roy-schedule-note">Remaining places include pending and confirmed reservations. Availability is rechecked when you submit. Times use the platform timezone (<?= $e(date_default_timezone_get()) ?>).</div>
      </section>
    <?php endif; ?>
  </div>
</main>
<script src="<?= $baseUrl ?>/assets/js/workspace-royal.js?v=1" defer></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
