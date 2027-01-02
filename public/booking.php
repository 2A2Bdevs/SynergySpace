<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/Controllers/BookingController.php';
try {
    $controller = new BookingController(new BookingService(getDatabaseConnection()));
    $result = $controller->request();
    require __DIR__ . '/../views/pages/booking.php';
} catch (Throwable $exception) {
    error_log('Booking page failed: ' . get_class($exception));
    http_response_code(500);
    echo 'Could not load the booking page. Check the Phase 6 and 6C database migrations and try again.';
}
