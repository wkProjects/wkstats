<?php

declare(strict_types=1);

namespace WkStats;

use DateTimeZone;

use function Symfony\Component\Clock\now;

/**
 * Day boundaries in German time (the site's time zone, set in bootstrap.php), as unix timestamps.
 * Queries compare them with `l_timestamp >= FROM_UNIXTIME(?)`: the database session runs in UTC
 * (Database), so that conversion is exact, and the index on l_timestamp is used.
 * Don't use CURRENT_DATE() for "heute": in UTC the day would start at 01:00 or 02:00 German time.
 *
 * "Now" is Symfony's clock (now()), which tests can set with ClockSensitiveTrait::mockTime().
 */
final class Clock
{
    /** Midnight at the start of today. */
    public static function todayStart(): int
    {
        return now()
            ->setTimezone(new DateTimeZone(date_default_timezone_get()))
            ->setTime(0, 0)
            ->getTimestamp();
    }
}
