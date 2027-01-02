<?php
declare(strict_types=1);
require_once __DIR__.'/../Services/BookingService.php';

/** Member-scoped fallback when the scheduled worker is not running.
 * Shared header and booking history use one synchronization per request. */
final class BookingUpdates
{
    private static array $synced=[];

    public static function sync(PDO $db,int $memberId): void
    {
        if (isset(self::$synced[$memberId])) return;
        (new BookingService($db))->autoApproveDue($memberId);
        self::$synced[$memberId]=true;
    }
}
