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

    public function testExistTime(): void
    {
        $this->assertSame('15 Jahren, 5 Monaten und 2 Tagen ', Format::existTime(new DateInterval('P15Y5M2D')));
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
