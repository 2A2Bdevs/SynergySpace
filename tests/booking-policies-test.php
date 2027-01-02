<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../app/Services/BookingRules.php';
function policyCheck(bool $ok,string $name):void {
    if (!$ok) throw new RuntimeException('FAIL: '.$name);
}
$now=new DateTimeImmutable('2027-01-02 08:00:00');
$row=['booking_date'=>'2027-01-02','start_time'=>'14:00:00','end_time'=>'16:00:00','created_epoch'=>$now->getTimestamp(),'booking_status'=>'pending','payment_choice'=>'venue','payment_status'=>'unpaid'];
$cut=$now->modify('+3 hours');
policyCheck(BookingRules::cancellationDeadline($row)===$cut->getTimestamp(),'08:00 to 14:00 midpoint is 11:00');
policyCheck(BookingRules::tenantCanCancel($row,$cut->modify('-1 second')),'before cutoff');
policyCheck(!BookingRules::tenantCanCancel($row,$cut),'at cutoff');
policyCheck(!BookingRules::tenantCanCancel(array_replace($row,['booking_status'=>'cancelled']),$now),'no repeat cancel');
policyCheck(BookingRules::minimumParty(15,$now->modify('+29 days')->format('Y-m-d'),$now)===1,'29 days');
foreach ([1=>1,2=>1,3=>1,4=>2,15=>5,16=>6,30=>10] as $capacity=>$minimum) {
    policyCheck(BookingRules::minimumParty($capacity,$now->modify('+30 days')->format('Y-m-d'),$now)===$minimum,'30 days capacity '.$capacity);
}
$deadline=BookingRules::paymentDeadline($row,$now);
policyCheck($deadline===$now->getTimestamp()+900,'15 minutes');
policyCheck(BookingRules::paymentDeadline($row,new DateTimeImmutable('2027-01-02 13:55:00'))===BookingRules::startEpoch($row),'cap at start');
$demo=array_replace($row,['booking_status'=>'approved','payment_choice'=>'online_demo','payment_status'=>'pending','payment_due_epoch'=>$deadline]);
policyCheck(BookingRules::status($demo,$now->modify('+899 seconds'))==='approved','unexpired demo payment');
policyCheck(BookingRules::status($demo,$now->modify('+900 seconds'))==='rejected','deadline passed');
policyCheck(BookingRules::status(array_replace($demo,['payment_status'=>'paid']),$now->modify('+900 seconds'))==='approved','paid unaffected');
echo "PASS: cancellation, advance-group and demo-payment boundaries.\n";
