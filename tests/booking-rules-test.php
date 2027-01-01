<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../app/Services/BookingService.php';
function checkBooking(bool $condition,string $label): void {
    if (!$condition) throw new RuntimeException('FAIL: '.$label);
}
function hold(string $start,string $end,int $size,string $status='pending',string $date='2027-01-04'): array {
    return ['booking_date'=>$date,'start_time'=>$start,'end_time'=>$end,'party_size'=>$size,'booking_status'=>$status];
}
$now=new DateTimeImmutable('2027-01-02 10:00:00');
$date='2027-01-04';
$hours=[['start_time'=>'09:00:00','end_time'=>'17:00:00']];
try {
    // Non-overlapping holds touching at 11:00 must not be added together.
    $rows=[hold('10:00:00','11:00:00',2),hold('11:00:00','12:00:00',2,'approved')];
    $segments=BookingRules::segments($hours,$rows,3,$date,$now);
    checkBooking(BookingRules::fits($segments,'10:00:00','12:00:00',1),'touching holds leave one place for whole interval');
    checkBooking(!BookingRules::fits($segments,'10:00:00','12:00:00',2),'reject more places than available');
    checkBooking(BookingRules::fits($segments,'12:00:00','13:00:00',3),'adjacent start after reservation');
    $rows[] = hold('10:30:00','11:30:00',1);
    $segments=BookingRules::segments($hours,$rows,3,$date,$now);
    checkBooking(!BookingRules::fits($segments,'10:00:00','12:00:00',1),'peak occupancy over whole request');
    checkBooking(BookingRules::fits($segments,'10:00:00','10:30:00',1),'available before peak');
    $other=[hold('09:00:00','17:00:00',3,'rejected'),hold('09:00:00','17:00:00',3,'cancelled')];
    checkBooking(BookingRules::fits(BookingRules::segments($hours,$other,3,$date,$now),'09:00:00','17:00:00',3),'rejected and cancelled release capacity');
    $split=[$hours[0]]; $split[0]['end_time']='12:00:00'; $split[]=['start_time'=>'13:00:00','end_time'=>'17:00:00'];
    checkBooking(!BookingRules::fits(BookingRules::segments($split,[],3,$date,$now),'11:00:00','14:00:00',1),'closure gap');
    checkBooking(BookingService::dailyRange($split)===null,'split day is not full-day bookable');
    checkBooking(BookingService::dailyRange($hours)===$hours[0],'continuous full-day range');
    $todayRows=[hold('09:00:00','12:00:00',2,'pending','2027-01-02'),hold('09:00:00','12:00:00',1,'approved','2027-01-02')];
    $today=BookingRules::segments($hours,$todayRows,3,'2027-01-02',$now);
    checkBooking($today[0]['start_time']==='10:01:00' && $today[0]['remaining']===2,'past pending expires, active continues');
    checkBooking(BookingRules::status($todayRows[0],$now)==='expired','pending expires at start');
    checkBooking(BookingRules::status($todayRows[1],$now)==='active','approved becomes active');
    checkBooking(BookingRules::status($todayRows[1],new DateTimeImmutable('2027-01-02 12:00:00'))==='completed','booking completed at end');
    checkBooking(BookingRules::amount(150,90,2,'hourly')==='4.50','hourly x duration x party');
    checkBooking(BookingRules::amount(1000,480,3,'daily')==='30.00','daily x party');
    checkBooking(BookingRules::amount(1,30,1,'hourly')==='0.01','half-cent rounds up');
    checkBooking(BookingRules::amount(0,60,3,'hourly')==='0.00','free listing');
    try { BookingRules::amount(9999999999,1440,100,'hourly'); throw new RuntimeException('FAIL: price overflow'); } catch(InvalidArgumentException) {}
    BookingRules::futureDate('2028-01-02',$now);
    try { BookingRules::futureDate('2028-01-03',$now); throw new RuntimeException('FAIL: horizon'); } catch(InvalidArgumentException) {}
    checkBooking(BookingRules::seconds('24:00:00')===86400,'midnight');
    echo "PASS: booking rule checks.\n";
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
