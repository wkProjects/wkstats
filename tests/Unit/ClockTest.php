<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use WkStats\Clock;

final class ClockTest extends TestCase
{
    use ClockSensitiveTrait;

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

    /** Clock::todayStart() at $time (UTC) */
    private static function todayStartAt(string $time): int
    {
        self::mockTime(new \DateTimeImmutable($time, new \DateTimeZone('UTC')));
        return Clock::todayStart();
    }

    public function testDayStartsAtGermanMidnight(): void
    {
        // 23:30 UTC on 21 Nov is already 22 Nov in Germany (CET = UTC+1)
        $this->assertSame(self::utc('2026-11-21 23:00:00'), self::todayStartAt('2026-11-21 23:30:00'));
    }

    public function testSummerTime(): void
    {
        $this->assertSame(self::utc('2026-06-30 22:00:00'), self::todayStartAt('2026-07-01 12:00:00'));
    }

    public function testDaysWithClockChange(): void
    {
        // Clocks go forward on 29 March 2026 and back on 25 October 2026: that day still starts at the old offset
        $this->assertSame(self::utc('2026-03-28 23:00:00'), self::todayStartAt('2026-03-29 12:00:00'));
        $this->assertSame(self::utc('2026-03-29 22:00:00'), self::todayStartAt('2026-03-30 12:00:00'));
        $this->assertSame(self::utc('2026-10-24 22:00:00'), self::todayStartAt('2026-10-25 12:00:00'));
        $this->assertSame(self::utc('2026-10-25 23:00:00'), self::todayStartAt('2026-10-26 12:00:00'));
    }
}
