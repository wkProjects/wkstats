<?php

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
        $this->assertSame(self::utc('2026-11-22 23:00:00'), Clock::tomorrowStart($now));
    }

    public function testSummerTime(): void
    {
        $now = self::utc('2026-07-01 12:00:00');
        $this->assertSame(self::utc('2026-06-30 22:00:00'), Clock::todayStart($now));
    }

    public function testDaysWithClockChange(): void
    {
        // Clocks go forward on 29 March 2026 (23 hours) and back on 25 October 2026 (25 hours)
        $march = self::utc('2026-03-29 12:00:00');
        $this->assertSame(23 * 3600, Clock::tomorrowStart($march) - Clock::todayStart($march));
        $october = self::utc('2026-10-25 12:00:00');
        $this->assertSame(25 * 3600, Clock::tomorrowStart($october) - Clock::todayStart($october));
    }
}
