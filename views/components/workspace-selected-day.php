<div class="roy-selected-day">
  <span class="roy-kicker">Selected date</span>
  <h3><?= $e($calendar['selected_label']) ?></h3>
  <?php if ($selectedDay['has_exception']): ?><span class="roy-tag roy-gold">Special schedule</span><?php endif; ?>
  <?php if (!$selectedDay['hours']): ?>
    <p class="roy-closed-note"><span class="roy-dot closed"></span> Closed on this date</p>
  <?php else: ?>
    <div class="roy-selected-hours">
      <?php foreach ($selectedDay['hours'] as $period): ?>
        <div class="roy-time-pill"><span class="roy-dot open"></span><?= $e(substr($period['start_time'], 0, 5)) ?> – <?= $e(substr($period['end_time'], 0, 5)) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p class="roy-help"><?= !empty($bookingCalendar)?$e(date_default_timezone_get()):'Workspace local time' ?></p>
</div>
