<?php
// Shared owner/public schedule. The entry page supplies $preview and $e.
?>
<div class="ws-table-wrap">
  <table class="ws-table ws-effective-table">
    <thead><tr><th>Date</th><th>Scheduled open hours</th><th>Schedule</th></tr></thead>
    <tbody>
    <?php foreach ($preview as $day): ?>
      <tr>
        <td><strong><?= $e($day['weekday']) ?></strong><br><small><?= $e($day['date']) ?></small></td>
        <td>
          <?php if (!$day['hours']): ?><span class="ws-chip ws-neutral">Closed</span>
          <?php else: ?>
            <div class="ws-intervals">
              <?php foreach ($day['hours'] as $period): ?>
                <span class="ws-chip ws-green"><?= $e(substr($period['start_time'], 0, 5)) ?> – <?= $e(substr($period['end_time'], 0, 5)) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </td>
        <td><?= $day['has_exception'] ? 'Special date' : 'Regular' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
