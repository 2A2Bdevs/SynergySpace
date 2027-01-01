<?php
// Shared month calendar. Inputs: $calendar, $days, $calendarPage, $calendarIdName, $id, $e.
$dayMap = array_column($days, null, 'date');
$calendarLink = static function(string $date) use ($calendarPage, $calendarIdName, $id): string {
    return $calendarPage . '?' . http_build_query([$calendarIdName => $id, 'from' => $date]) . '#calendar';
};
$selectedDay = $dayMap[$calendar['selected']] ?? ['hours' => [], 'has_exception' => false];
?>
<div class="roy-calendar" aria-label="Availability calendar">
  <div class="roy-cal-heading">
    <h3><?= $e($calendar['label']) ?></h3>
    <div class="roy-cal-arrows">
      <?php if ($calendar['previous']): ?>
        <a class="roy-icon-button" href="<?= $e($calendarLink($calendar['previous'])) ?>" aria-label="Previous month">‹</a>
      <?php else: ?><span class="roy-icon-button is-disabled" aria-hidden="true">‹</span><?php endif; ?>
      <?php if ($calendar['next']): ?>
        <a class="roy-icon-button" href="<?= $e($calendarLink($calendar['next'])) ?>" aria-label="Next month">›</a>
      <?php else: ?><span class="roy-icon-button is-disabled" aria-hidden="true">›</span><?php endif; ?>
    </div>
  </div>
  <form class="roy-cal-nav" method="get" action="<?= $e($calendarPage) ?>#calendar">
    <input type="hidden" name="<?= $e($calendarIdName) ?>" value="<?= $id ?>">
    <select name="month" aria-label="Month">
      <?php for ($m = 1; $m <= 12; $m++): ?>
        <option value="<?= $m ?>" <?= $m === $calendar['month'] ? 'selected' : '' ?>><?= $e(date('M', mktime(0, 0, 0, $m, 1, 2000))) ?></option>
      <?php endfor; ?>
    </select>
    <select name="year" aria-label="Year">
      <?php for ($y = $calendar['year_min']; $y <= $calendar['year_max']; $y++): ?>
        <option value="<?= $y ?>" <?= $y === $calendar['year'] ? 'selected' : '' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <button class="roy-btn roy-btn-outline roy-small" type="submit">Go</button>
    <?php if ($calendar['selected'] !== $calendar['window']['today']): ?>
      <a class="roy-today" href="<?= $e($calendarLink($calendar['window']['today'])) ?>">Today</a>
    <?php endif; ?>
  </form>
  <div class="roy-calendar-grid">
    <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dayLabel): ?>
      <div class="roy-week-label"><?= $dayLabel ?></div>
    <?php endforeach; ?>
    <?php foreach ($calendar['cells'] as $cell): ?>
      <?php if (!$cell): ?><div class="roy-cal-blank"></div>
      <?php elseif (!$cell['enabled']): ?>
        <span class="roy-day is-disabled" aria-label="<?= $e($cell['label'] . ', outside allowed date range') ?>"><?= $cell['day'] ?></span>
      <?php else:
        $info = $dayMap[$cell['date']] ?? ['hours' => [], 'has_exception' => false];
        $isOpen = count($info['hours']) > 0;
        $isSelected = $cell['date'] === $calendar['selected'];
        $noBooking = $isOpen && array_key_exists('bookable', $info) && !$info['bookable'];
        $classes = 'roy-day ' . ($noBooking ? 'is-full' : ($isOpen ? 'is-open' : 'is-closed')) . ($info['has_exception'] ? ' is-special' : '') . ($isSelected ? ' is-selected' : '');
        $label = $cell['label'] . ($noBooking ? ', no bookable time' : ($isOpen ? (!empty($bookingCalendar) ? ', bookable' : ', scheduled open') : ', closed')) . ($info['has_exception'] ? ', special schedule' : '');
      ?>
        <a href="<?= $e($calendarLink($cell['date'])) ?>" class="<?= $e($classes) ?>" aria-label="<?= $e($label) ?>" <?= $isSelected ? 'aria-current="date"' : '' ?>>
          <span><?= $cell['day'] ?></span>
          <span class="roy-day-dot" aria-hidden="true"></span>
          <?php if ($info['has_exception']): ?><span class="roy-special-mark" aria-hidden="true"></span><?php endif; ?>
        </a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="roy-legend" aria-label="Calendar legend">
    <span><i class="roy-dot open"></i><?= !empty($bookingCalendar) ? 'Bookable' : 'Scheduled open' ?></span>
    <?php if (!empty($bookingCalendar)): ?><span><i class="roy-dot full"></i>No bookable time</span><?php endif; ?>
    <span><i class="roy-dot closed"></i>Closed</span>
    <span><i class="roy-dot special"></i>Exception</span>
  </div>
</div>
