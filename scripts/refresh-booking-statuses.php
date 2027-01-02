<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../app/Services/BookingService.php';
require_once __DIR__.'/../app/Services/ModerationService.php';
try {
    $db=getDatabaseConnection();
    $counts=['reactivated_accounts'=>(new ModerationService($db))->reactivateDue()];
    $counts+=(new BookingService($db))->autoApproveDue();
    $counts+=(new Booking($db))->refresh(BookingRules::now());
    echo json_encode($counts,JSON_THROW_ON_ERROR).PHP_EOL;
} catch(Throwable $e) {
    fwrite(STDERR,"Could not refresh booking states. Check the database and try again.\n");
    exit(1);
}
