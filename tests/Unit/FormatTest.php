<?php

namespace WkStats\Tests\Unit;

use DateInterval;
use PHPUnit\Framework\TestCase;
use WkStats\Format;

final class FormatTest extends TestCase
{
    public function testLoginGraphWithoutLogins(): void
    {
        $this->assertStringContainsString('Keine Logins gezählt', Format::loginGraph(0, 0));
    }

    public function testLoginGraphOnlyOneKind(): void
    {
        $this->assertStringContainsString("guest_graph' style='width:100%;'", Format::loginGraph(0, 5));
        $this->assertStringContainsString("reg_graph' style='width:100%;'", Format::loginGraph(5, 0));
    }

    public function testLoginGraphShares(): void
    {
        $html = Format::loginGraph(3, 1);
        $this->assertStringContainsString("width:75%", $html);
        $this->assertStringContainsString("width:25%", $html);
    }

    public function testLongDateUsesGermanMonthNames(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('Europe/Berlin');
        try {
            $this->assertSame('3. März 2026', Format::longDate(mktime(12, 0, 0, 3, 3, 2026)));
            $this->assertSame('22. November 2026', Format::longDate(mktime(12, 0, 0, 11, 22, 2026)));
            // 23:30 UTC on 31 December is already 1 January in Germany
            $this->assertSame('1. Januar 2027', Format::longDate(gmmktime(23, 30, 0, 12, 31, 2026)));
        } finally {
            date_default_timezone_set($zone);
        }
    }

    public function testMonthName(): void
    {
        $this->assertSame('Januar', Format::monthName(new \DateTimeImmutable('2026-01-15')));
        $this->assertSame('März', Format::monthName(new \DateTimeImmutable('2026-03-01')));
        $this->assertSame('Dezember', Format::monthName(new \DateTimeImmutable('2026-12-31')));
    }

    public function testExistTime(): void
    {
        $this->assertSame('15 Jahren, 5 Monaten und 2 Tagen', Format::existTime(new DateInterval('P15Y5M2D')));
        $this->assertSame('17 Jahren und 5 Monaten', Format::existTime(new DateInterval('P17Y5M')), 'no trailing "und" without days');
        $this->assertSame('1 Jahr und 1 Tag', Format::existTime(new DateInterval('P1Y1D')));
        $this->assertSame('3 Jahren', Format::existTime(new DateInterval('P3Y')));
    }

    public function testSmilies(): void
    {
        $html = Format::smilies('Hallo :-) und ;)');
        $this->assertStringContainsString('happy.png', $html);
        $this->assertStringContainsString('zwinker.png', $html);
        $this->assertStringNotContainsString(':-)', strip_tags($html));
    }
}
