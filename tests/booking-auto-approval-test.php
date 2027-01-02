<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../app/Services/BookingRules.php';
function verifyAuto(bool $ok,string $case):void {
    if (!$ok) throw new RuntimeException('FAIL: '.$case);
}
$now=new DateTimeImmutable('2027-01-02 10:30:00');
$row=['booking_status'=>'pending','booking_date'=>'2027-01-03','start_time'=>'09:00:00','end_time'=>'10:00:00','created_epoch'=>$now->getTimestamp()-1800];
verifyAuto(BookingRules::autoApprovalDue($row,$now),'exact 30 minutes');
verifyAuto(!BookingRules::autoApprovalDue(array_replace($row,['created_epoch'=>$now->getTimestamp()-1799]),$now),'one second early');
verifyAuto(BookingRules::autoApprovalDue(array_replace($row,['created_epoch'=>$now->getTimestamp()-1801]),$now),'one second late');
foreach (['approved','active','completed','rejected','cancelled','expired'] as $status) {
    verifyAuto(!BookingRules::autoApprovalDue(array_replace($row,['booking_status'=>$status]),$now),'never revive '.$status);
}
verifyAuto(!BookingRules::autoApprovalDue(array_replace($row,['booking_date'=>'2027-01-02','start_time'=>'10:30:00']),$now),'start time reached');
verifyAuto(!BookingRules::autoApprovalDue(array_replace($row,['booking_date'=>'2027-01-02','start_time'=>'10:29:00']),$now),'past start');
verifyAuto(!BookingRules::autoApprovalDue(array_replace($row,['created_epoch'=>null]),$now),'missing creation time');
echo "PASS: automatic approval deadline checks.\n";
