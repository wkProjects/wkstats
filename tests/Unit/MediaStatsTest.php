<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use WkStats\Format;
use WkStats\MediaStats;

final class MediaStatsTest extends TestCase
{
    use ClockSensitiveTrait;

    public function testAgeCountsFromTheFirstLogin(): void
    {
        self::mockTime('2026-06-22T14:00:00+0200');
        $age = MediaStats::age();
        $this->assertSame([17, 0, 0], [$age->y, $age->m, $age->d]);

        self::mockTime('2026-12-07T12:00:00+0100');
        $age = MediaStats::age();
        $this->assertSame([17, 5, 14], [$age->y, $age->m, $age->d]);
        $this->assertSame('17 Jahren, 5 Monaten und 14 Tagen', Format::existTime($age));
    }
}
