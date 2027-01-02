<?php
declare(strict_types=1);
$day=$result['day']; $quote=$result['quote']; $input=$result['input']; $id=(int)$result['id'];
$e=static fn(mixed $v): string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$pageTitle='Request a booking | SynergySpace'; $pageStylesheet='workspace-royal.css'; $bookingStyles=true;
require __DIR__.'/../layouts/public-header.php';
$back=$baseUrl.'/workspace-details.php?id='.$id.'&from='.rawurlencode($result['date']).'#calendar';
$url=$baseUrl.'/booking.php?workspace_id='.$id.'&date='.rawurlencode($result['date']);
?>
<main class="roy-page booking-page"><div class="container roy-container booking-container">
  <a class="roy-back" href="<?= $e($id?$back:$baseUrl.'/workspaces.php') ?>">← <?= $id?'Back to workspace':'Explore workspaces' ?></a>
  <div class="roy-banner"><div><h1>Request a booking</h1><p>Choose your hours and group size, then review the cost before sending your request.</p></div><a href="<?= $baseUrl ?>/my-bookings.php" class="roy-btn roy-btn-light">My bookings</a></div>
  <?php if ($result['error']!==''): ?><p class="roy-flash error booking-flash" role="alert"><?= $e($result['error']) ?></p><?php endif; ?>
  <?php if (!$day): ?>
    <section class="roy-panel booking-flash"><h2>Booking unavailable</h2><p>Return to the listing to choose another date or workspace.</p><a class="roy-btn roy-btn-primary" href="<?= $e($id?$back:$baseUrl.'/workspaces.php') ?>">Explore availability</a></section>
  <?php else:
    $w=$day['workspace']; $minimum=(int)$day['minimum_party']; $dateLabel=WorkspaceSchedule::date($day['date'])->format('l, F j, Y');
    $hourly=$w['hourly_rate']!==null && $day['windows'];
    $daily=$w['daily_rate']!==null && $day['daily'] && BookingRules::fits($day['segments'],$day['daily']['start_time'],$day['daily']['end_time'],$minimum);
    $first=$day['windows'][0]??null;
    $start=$input['start']??($first?substr($first['start_time'],0,5):'09:00');
    $end=$input['end']??($first?substr(BookingRules::time(min(BookingRules::seconds($first['start_time'])+3600,BookingRules::seconds($first['end_time']))),0,5):'10:00');
    $type=$input['type']??($hourly?'hourly':'daily');
  ?>
  <div class="booking-checkout">
    <section class="roy-panel">
      <div class="roy-section-title"><div><h2><?= $quote?'Review your request':'Booking details' ?></h2><p><?= $e($dateLabel) ?> · <?= $e(date_default_timezone_get()) ?></p></div><a class="roy-link" href="<?= $e($back) ?>">Change date</a></div>
      <?php if ($quote): ?>
        <dl class="booking-review">
          <div><dt>Selected period</dt><dd><?= $e(substr($quote['start'],0,5).' – '.substr($quote['end'],0,5)) ?></dd></div>
          <div><dt>Rate</dt><dd><?= $e(ucfirst($quote['type'])) ?> · <?= number_format($quote['rate_cents']/100,2,'.','') ?> per person</dd></div>
          <div><dt>Group size</dt><dd><?= (int)$quote['party'] ?></dd></div>
          <div><dt>Duration</dt><dd><?= intdiv($quote['minutes'],60) ?>h <?= $quote['minutes']%60 ?>m</dd></div>
          <?php if ($quote['notes']!==''): ?><div><dt>Notes to owner</dt><dd><?= nl2br($e($quote['notes'])) ?></dd></div><?php endif; ?>
        </dl>
        <div class="booking-policy"><strong>Payment method: <?= $quote['payment_choice']==='online_demo'?'Online demo (no real charge)':'Pay at workspace' ?></strong><p>Cancellation closes halfway between submission and the reservation start. Your exact deadline will appear in My bookings.</p><?php if ($quote['payment_choice']==='online_demo'): ?><p>After approval, complete demo payment within 15 minutes or before the booking starts, whichever comes first. Otherwise the booking is automatically rejected.</p><?php endif; ?></div><div class="booking-total"><span>Total quoted amount</span><strong><?= $e($quote['amount']) ?></strong></div>
        <p class="roy-help booking-spaced">Your request starts as Pending and reserves these places. The owner can approve or reject it. Eligible requests automatically approve after 30 minutes if the reserved time has not started. No money is collected when you submit.</p>
        <form method="post" action="<?= $e($url) ?>" class="roy-form booking-confirm">
          <input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>">
          <input type="hidden" name="action" value="confirm">
          <?php foreach (['type'=>$quote['type'],'start'=>substr($quote['start'],0,5),'end'=>substr($quote['end'],0,5),'party'=>$quote['party'],'notes'=>$quote['notes'],'expected_amount'=>$quote['amount'],'payment_choice'=>$quote['payment_choice']] as $key=>$val): ?>
            <input type="hidden" name="<?= $e($key) ?>" value="<?= $e($val) ?>">
          <?php endforeach; ?>
          <button class="roy-btn roy-btn-primary roy-wide" type="submit">Send booking request</button>
          <a class="roy-link" href="<?= $e($url) ?>">Edit booking details</a>
        </form>
      <?php elseif (!$day['bookable']): ?>
        <div class="booking-empty"><h3>No bookable times on this date</h3><p>This date requires at least <?= $minimum ?> <?= $minimum===1?'person':'people' ?> and has no qualifying period. Choose another day or explore other workspaces.</p><a class="roy-btn roy-btn-primary" href="<?= $e($back) ?>">Choose another date</a></div>
      <?php else: ?>
        <form class="roy-form booking-form" method="post" action="<?= $e($url) ?>" data-booking-form
          data-hourly="<?= $e($w['hourly_rate']??'') ?>" data-daily="<?= $e($w['daily_rate']??'') ?>"
          data-daily-start="<?= $e($day['daily']?substr($day['daily']['start_time'],0,5):'') ?>"
          data-daily-end="<?= $e($day['daily']?substr($day['daily']['end_time'],0,5):'') ?>"
          data-minimum="<?= $minimum ?>" data-capacity="<?= (int)$w['capacity'] ?>" data-segments="<?= $e(json_encode($day['segments'],JSON_THROW_ON_ERROR)) ?>">
          <input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>">
          <input type="hidden" name="action" value="review">
          <fieldset class="booking-rate-options"><legend>Choose a rate</legend>
            <?php if ($hourly): ?><label class="booking-rate"><input type="radio" name="type" value="hourly" <?= $type==='hourly'||!$daily?'checked':'' ?>><span><strong>Hourly</strong><small><?= $e($w['hourly_rate']) ?> per hour / person</small></span></label><?php endif; ?>
            <?php if ($daily): ?><label class="booking-rate"><input type="radio" name="type" value="daily" <?= $type==='daily'||!$hourly?'checked':'' ?>><span><strong>Full day</strong><small><?= $e($w['daily_rate']) ?> per day / person · <?= $e(substr($day['daily']['start_time'],0,5).'–'.substr($day['daily']['end_time'],0,5)) ?></small></span></label><?php endif; ?>
          </fieldset>
          <label class="roy-field">Number of people
            <input type="number" name="party" min="<?= $minimum ?>" max="<?= (int)$w['capacity'] ?>" value="<?= $e($input['party']??$minimum) ?>" required step="1">
          </label>
          <p class="roy-help">Minimum <?= $minimum ?> <?= $minimum===1?'person':'people' ?> for this date. Bookings 30 or more calendar days ahead require at least one-third of total capacity (rounded up). For a smaller group, choose a nearer date.</p>
          <div class="booking-time-fields" data-hourly-fields>
            <label class="roy-field">Starts at<input type="time" name="start" value="<?= $e($start) ?>" required></label>
            <label class="roy-field">Ends at<input type="time" name="end" value="<?= $e($end==='24:00'?'23:59':$end) ?>" required><span class="booking-midnight-display" data-midnight-display hidden>24:00 (midnight)</span></label>
            <label class="booking-midnight"><input name="midnight" type="checkbox" value="1" <?= $end==='24:00'?'checked':'' ?>> End at midnight (24:00, only if the workspace is open until midnight)</label>
          </div>
          <div class="booking-daily-note" data-daily-note hidden>Full-day requests cover the complete uninterrupted opening period shown above.</div>
          <div class="booking-availability-message" data-booking-message aria-live="polite"></div>
          <div class="booking-alternatives" data-booking-alternatives hidden></div>
          <fieldset class="booking-rate-options"><legend>Payment method</legend>
            <label class="booking-rate"><input type="radio" name="payment_choice" value="venue" <?= ($input['payment_choice']??'venue')==='venue'?'checked':'' ?>><span><strong>Pay at workspace</strong><small>Arrange payment with the owner.</small></span></label>
            <?php if (EmailService::isLocalTesting()): ?><label class="booking-rate"><input type="radio" name="payment_choice" value="online_demo" <?= ($input['payment_choice']??'venue')==='online_demo'?'checked':'' ?>><span><strong>Online payment · Demo</strong><small>Simulate payment within 15 minutes of approval, or before start. No real money or card details.</small></span></label><?php endif; ?>
          </fieldset>
          <label class="roy-field">Notes for the owner <small>Optional</small>
            <textarea name="notes" maxlength="500" rows="3" placeholder="Anything the owner should know?"><?= $e($input['notes']??'') ?></textarea>
          </label>
          <div class="booking-total" data-estimate hidden><span>Estimated total</span><strong data-estimate-value>—</strong></div>
          <p class="roy-help">Rates are per person in the listing's currency. The owner may approve your request sooner; eligible pending requests are automatically approved after 30 minutes. Tenant cancellation closes halfway between submission and the booking start.</p>
          <button class="roy-btn roy-btn-primary roy-wide" type="submit">Review booking →</button>
        </form>
      <?php endif; ?>
    </section>
    <aside class="roy-panel booking-summary">
      <span class="roy-kicker">Your workspace</span><h2><?= $e($w['title']) ?></h2><p class="roy-muted"><?= $e($w['address']) ?> · <?= $e($w['city']) ?></p>
      <div class="booking-summary-date"><strong><?= $e($dateLabel) ?></strong><small>Maximum capacity: <?= (int)$w['capacity'] ?> people</small></div>
      <h3>Remaining places by time</h3>
      <?php if (!$day['segments']): ?><p class="roy-muted">No upcoming scheduled hours.</p><?php else: ?>
        <ul class="booking-segments">
        <?php foreach ($day['segments'] as $segment): ?>
          <li><span><?= $e((substr($segment['start_time'],-2)==='00'?substr($segment['start_time'],0,5):$segment['start_time']).' – '.(substr($segment['end_time'],-2)==='00'?substr($segment['end_time'],0,5):$segment['end_time'])) ?></span><span class="roy-tag <?= $segment['remaining']>0?'roy-green':'roy-red' ?>"><?= $segment['remaining']>0?(int)$segment['remaining'].' left':'Full' ?></span></li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p class="roy-help">Availability is checked again when you send the request. Pending and confirmed bookings count toward capacity.</p>
    </aside>
  </div>
  <?php endif; ?>
</div></main>
<script src="<?= $baseUrl ?>/assets/js/booking.js?v=3" defer></script>
<?php require __DIR__.'/../layouts/footer.php'; ?>
