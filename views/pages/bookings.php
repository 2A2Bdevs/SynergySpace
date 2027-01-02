<?php
declare(strict_types=1);
$owner=$result['owner']; $filter=$result['filter']; $counts=$result['counts']; $workspaceFilter=$result['workspace_filter'];
$e=static fn(mixed $v): string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$pageTitle=($owner?'Booking Requests':'My Bookings').' | SynergySpace'; $pageStylesheet='workspace-royal.css'; $bookingStyles=true;
require __DIR__.'/../layouts/public-header.php';
$file=$baseUrl.'/'.($owner?'booking-requests.php':'my-bookings.php');
$link=static function(string $status,int $page=1) use($file,$workspaceFilter):string {
    return $file.'?'.http_build_query(array_filter(['status'=>$status,'page'=>$page,'workspace_id'=>$workspaceFilter]));
};
$statusText=[
    'pending'=>'Waiting for owner review',
    'approved'=>'Your reservation is confirmed',
    'active'=>'The reserved time is in progress',
    'completed'=>'The reserved time has ended',
    'rejected'=>'The owner declined this request',
    'cancelled'=>'This reservation was cancelled',
    'expired'=>'The start time passed without approval'
];
?>
<main class="roy-page booking-page" data-booking-history data-server-now="<?= time() ?>"><div class="container roy-container">
  <a class="roy-back" href="<?= $baseUrl ?>/index.php">← Home</a>
  <section class="roy-banner"><div><h1><?= $owner?'Booking requests':'My bookings' ?></h1><p><?= $owner?'Review requests for your workspaces and manage confirmed reservations.':'Track requests, confirmed reservations and past bookings.' ?></p></div><a class="roy-btn roy-btn-primary" href="<?= $baseUrl ?>/<?= $owner?'my-workspaces.php':'workspaces.php' ?>"><?= $owner?'My workspaces':'Find a workspace' ?></a></section>
  <nav class="roy-section-nav booking-nav" aria-label="Booking navigation">
    <a class="<?= !$owner?'current':'' ?>" href="<?= $baseUrl ?>/my-bookings.php" <?= !$owner?'aria-current="page"':'' ?>>My bookings</a>
    <a class="<?= $owner?'current':'' ?>" href="<?= $baseUrl ?>/booking-requests.php" <?= $owner?'aria-current="page"':'' ?>>Booking requests<?php if ($pendingOwnerCount>0): ?> <span class="booking-count"><?= $pendingOwnerCount ?></span><?php endif; ?></a>
    <a href="<?= $baseUrl ?>/my-workspaces.php">My workspaces</a>
  </nav>
  <?php if (!empty($result['flash']['message'])): ?><p role="status" class="roy-flash <?= $result['flash']['success']?'success':'error' ?>"><?= $e($result['flash']['message']) ?></p><?php endif; ?>
  <div class="booking-metrics">
    <?php foreach (['All bookings'=>$result['total'],'Awaiting approval'=>$counts['pending']??0,'Approved'=>$counts['approved']??0,'Active'=>$counts['active']??0,'Completed'=>$counts['completed']??0] as $label=>$value): ?>
      <div class="roy-panel booking-metric"><span><?= $label ?></span><strong><?= (int)$value ?></strong></div>
    <?php endforeach; ?>
  </div>
  <section class="roy-panel booking-history">
    <div class="roy-section-title"><div><h2><?= $owner?'Requests and reservations':'Your booking history' ?></h2><p><?= (int)$result['filtered'] ?> entries · Times in <?= $e(date_default_timezone_get()) ?> · <a class="roy-link" href="<?= $e($link($filter,$result['page'])) ?>">Refresh status</a></p></div>
      <?php if ($workspaceFilter): ?><a class="roy-link" href="<?= $e($file) ?>">Show all workspaces</a><?php endif; ?>
      <form class="booking-filter" method="get" action="<?= $e($file) ?>">
        <?php if ($workspaceFilter): ?><input type="hidden" name="workspace_id" value="<?= $workspaceFilter ?>"><?php endif; ?>
        <label for="booking-status-filter">Status</label>
        <select id="booking-status-filter" name="status">
          <?php foreach (array_merge(['all'],BookingRules::STATUSES) as $s): ?><option value="<?= $e($s) ?>" <?= $s===$filter?'selected':'' ?>><?= $s==='all'?'All statuses':$e(ucfirst($s)) ?></option><?php endforeach; ?>
        </select><button class="roy-btn roy-btn-outline roy-small" type="submit">Filter</button>
      </form>
    </div>
    <?php if (!$result['rows']): ?><div class="booking-empty"><h3><?= $result['total']?'No matching bookings':($owner?'No booking requests yet':'No bookings yet') ?></h3><p><?= $result['total']?'Try another status filter.':($owner?'Requests will appear here after a member chooses your workspace.':'Choose a workspace and send your first booking request.') ?></p><a class="roy-btn roy-btn-primary" href="<?= $result['total']?$e($link('all')):$baseUrl.'/'.($owner?'my-workspaces.php':'workspaces.php') ?>"><?= $result['total']?'Show all':($owner?'View my workspaces':'Explore workspaces') ?></a></div>
    <?php else: ?>
      <div class="booking-list">
      <?php foreach ($result['rows'] as $row):
        $status=$row['display_status']; $bid=(int)$row['booking_id']; $wid=(int)$row['workspace_id'];
        $now=BookingRules::now();
        $isDemo=($row['payment_choice']??'venue')==='online_demo';
        $awaiting=BookingRules::awaitingPayment($row) && !BookingRules::paymentExpired($row,$now);
        $cancelDeadline=BookingRules::cancellationDeadline($row);
        $canCancel=$owner?$status==='approved':BookingRules::tenantCanCancel($row,$now);
        $actions=[];
        if ($owner && $status==='pending' && $row['payment_status']==='unpaid') $actions=['approve'=>'Approve','reject'=>'Reject'];
        elseif ($canCancel && ($row['payment_status']==='unpaid'||$isDemo)) $actions=['cancel'=>'Cancel booking'];
        if (!$owner && $awaiting && EmailService::isLocalTesting()) $actions=['pay_demo'=>'Simulate payment']+$actions;
        $description=$awaiting?'Approved — awaiting demo payment':($isDemo && $status==='rejected' && $row['payment_status']==='failed'?'Payment deadline passed; places released':($statusText[$status]??'Booking updated'));
        $paymentLabel=$isDemo?match($row['payment_status']) {'paid'=>'Demo paid','pending'=>'Demo payment pending','failed'=>'Payment deadline expired','refunded'=>'Demo refunded',default=>'Demo not paid'}:ucfirst($row['payment_status']);
      ?>
        <article class="booking-item">
          <div class="booking-state-panel state-<?= $e($status) ?>">
            <div><span class="booking-state-label">Booking status</span><strong class="booking-state-title"><?= $e(ucfirst($status)) ?></strong><p><?= $e($description) ?></p></div>
            <?php if ($status==='pending' && !empty($row['created_epoch'])):
                $deadline=(int)$row['created_epoch']+BookingRules::AUTO_APPROVAL_SECONDS;
                $startAt=WorkspaceSchedule::date($row['booking_date'])->setTime((int)substr($row['start_time'],0,2),(int)substr($row['start_time'],3,2),(int)substr($row['start_time'],6,2))->getTimestamp();
                $deadlineLabel=(new DateTimeImmutable('@'.$deadline))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('M j, H:i');
            ?>
              <div class="booking-deadline">
                <?php if ($row['payment_status']!=='unpaid'): ?><strong>Manual review required</strong>
                <?php elseif ($startAt<=$deadline): ?><strong>Owner review needed before start</strong><small>Starts before the 30-minute deadline; expires if unapproved.</small>
                <?php elseif ($deadline<=time()): ?><strong>Automatic approval due</strong><small>Pending until the system can safely approve; owner review may be needed.</small>
                <?php else: ?><strong>Automatic approval at <?= $e($deadlineLabel) ?></strong><small data-approval-deadline="<?= $deadline ?>">If eligible and still pending</small><?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if ($awaiting): ?><div class="booking-deadline"><strong>Pay by <?= $e(BookingRules::epochLabel((int)$row['payment_due_epoch'])) ?></strong><small data-payment-deadline="<?= (int)$row['payment_due_epoch'] ?>">15-minute limit; no real money</small></div><?php endif; ?>
          </div>
          <div class="booking-item-main"><div class="booking-id">Booking #<?= $bid ?></div>
            <h3><a href="<?= $baseUrl ?>/workspace-details.php?id=<?= $wid ?>"><?= $e($row['title']) ?></a></h3>
            <p class="roy-muted"><?= $e($row['city']) ?> · <?= $owner?'Requested by':'Hosted by' ?> <?= $e(($owner?$row['tenant_name']:$row['owner_name'])??'Member') ?></p>
            <a class="roy-link" href="<?= $baseUrl ?>/trust-safety.php?booking_id=<?= $bid ?>">Report a concern</a>
            <?php if (!empty($row['notes'])): ?><details class="booking-notes"><summary>Booking notes</summary><p><?= nl2br($e($row['notes'])) ?></p></details><?php endif; ?>
          </div>
          <div class="booking-item-details">
            <div><small>Date</small><strong><?= $e(WorkspaceSchedule::date($row['booking_date'])->format('D, M j, Y')) ?></strong></div>
            <div><small>Time</small><strong><?= $e(substr($row['start_time'],0,5).' – '.substr($row['end_time'],0,5)) ?></strong></div>
            <div><small>People / rate</small><strong><?= (int)$row['party_size'] ?> · <?= $e(ucfirst($row['booking_rate_type']??'Legacy')) ?></strong></div>
            <div><small>Total / payment</small><strong><?= $e($row['total_amount']) ?> · <?= $e($paymentLabel) ?></strong></div>
          </div>
          <?php if (!$owner && in_array($status,['pending','approved'],true)): ?><div class="booking-policy booking-item-policy"><strong><?= $canCancel?'Cancellation available':'Cancellation closed' ?></strong><p><?= $cancelDeadline!==null?'Tenant cancellation cutoff: '.$e(BookingRules::epochLabel($cancelDeadline)).'.':'No valid cancellation deadline.' ?> <?= $canCancel?'Cancel before this time.':'Contact the owner if you need assistance.' ?></p></div><?php endif; ?>
          <?php if ($actions): ?><div class="booking-item-actions">
            <?php foreach ($actions as $action=>$label): ?>
              <form method="post" action="<?= $e($link($filter,$result['page'])) ?>" <?= $action==='approve'?'':'data-confirm-action="'.$e($label.' #'.$bid.'?').'"' ?>>
                <input type="hidden" name="csrf_token" value="<?= $e(AuthSession::csrfToken()) ?>">
                <input type="hidden" name="booking_id" value="<?= $bid ?>"><input type="hidden" name="action" value="<?= $action ?>">
                <button type="submit" class="roy-btn <?= in_array($action,['approve','pay_demo'],true)?'roy-btn-primary':'roy-btn-danger' ?> roy-small"><?= $label ?></button>
              </form>
            <?php endforeach; ?>
          </div><?php endif; ?>
        </article>
      <?php endforeach; ?>
      </div>
      <nav class="booking-pagination" aria-label="Booking pages">
        <?php if ($result['page']>1): ?><a class="roy-btn roy-btn-outline roy-small" href="<?= $e($link($filter,$result['page']-1)) ?>">← Previous</a><?php endif; ?>
        <span>Page <?= (int)$result['page'] ?> of <?= (int)$result['pages'] ?></span>
        <?php if ($result['page']<$result['pages']): ?><a class="roy-btn roy-btn-outline roy-small" href="<?= $e($link($filter,$result['page']+1)) ?>">Next →</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>
  <p class="roy-help">Eligible pending requests are automatically approved after 30 minutes, if the reserved time has not started. Remaining pending requests expire at their start time. Approved bookings become active at their start time and completed at their end time. Tenant cancellation closes at the midpoint between request and start. Demo online payments expire after 15 minutes of approval or at the booking start, whichever comes first. No actual payment or attendance verification is included.</p>
</div></main>
<script src="<?= $baseUrl ?>/assets/js/booking.js?v=3" defer></script>
<?php require __DIR__.'/../layouts/footer.php'; ?>
