<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Clock;

final class ClockTest extends TestCase
{
    private string $zone;

    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
        date_default_timezone_set('Europe/Berlin');   // as bootstrap.php
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->zone);
    }

    private static function utc(string $time): int
    {
        return (new \DateTimeImmutable($time, new \DateTimeZone('UTC')))->getTimestamp();
    }

    public function testDayStartsAtGermanMidnight(): void
    {
        // 23:30 UTC on 21 Nov is already 22 Nov in Germany (CET = UTC+1)
        $now = self::utc('2026-11-21 23:30:00');
        $this->assertSame(self::utc('2026-11-21 23:00:00'), Clock::todayStart($now));
    }

    public function testSummerTime(): void
    {
        $now = self::utc('2026-07-01 12:00:00');
        $this->assertSame(self::utc('2026-06-30 22:00:00'), Clock::todayStart($now));
    }

    public function testDaysWithClockChange(): void
    {
        // Clocks go forward on 29 March 2026 and back on 25 October 2026: that day still starts at the old offset
        $this->assertSame(self::utc('2026-03-28 23:00:00'), Clock::todayStart(self::utc('2026-03-29 12:00:00')));
        $this->assertSame(self::utc('2026-03-29 22:00:00'), Clock::todayStart(self::utc('2026-03-30 12:00:00')));
        $this->assertSame(self::utc('2026-10-24 22:00:00'), Clock::todayStart(self::utc('2026-10-25 12:00:00')));
        $this->assertSame(self::utc('2026-10-25 23:00:00'), Clock::todayStart(self::utc('2026-10-26 12:00:00')));
    }
}
