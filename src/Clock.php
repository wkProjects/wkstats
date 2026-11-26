<?php

declare(strict_types=1);

namespace WkStats;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Day boundaries in German time (the site's time zone, set in bootstrap.php), as unix timestamps.
 * Queries compare them with `l_timestamp >= FROM_UNIXTIME(?)`: the database session runs in UTC
 * (Database), so that conversion is exact, and the index on l_timestamp is used.
 * Don't use CURRENT_DATE() for "heute": in UTC the day would start at 01:00 or 02:00 German time.
 */
final class Clock
{
    /** Midnight at the start of the day of $now (default: now). */
    public static function todayStart(?int $now = null): int
    {
        return (new DateTimeImmutable('@' . ($now ?? time())))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()))
            ->setTime(0, 0)
            ->getTimestamp();
    }
}
