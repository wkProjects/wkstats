<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Toplist;

final class ToplistTest extends TestCase
{
    public function testChatLinkUsesOwnPageWhenValid(): void
    {
        $this->assertSame('https://example.org/?a=1&b=2', Toplist::chatLink(1, 'chat', 'https://example.org/?a=1&b=2'));
    }

    public function testChatLinkFallsBackToWebkicksForInvalidPages(): void
    {
        $this->assertSame('https://server2.webkicks.de/mein-chat/', Toplist::chatLink(2, 'mein-chat', 'javascript:alert(1)'));
        $this->assertSame('https://server2.webkicks.de/a%20b/', Toplist::chatLink('2', 'a b'));
    }

    public function testLabelFallsBackToServerAndChat(): void
    {
        $this->assertSame('<b>Titel</b>', Toplist::label(1, 'chat', '<b>Titel</b>'), 'escaped by the template, not here');
        $this->assertSame('server1 / chat', Toplist::label(1, 'chat'));
        $this->assertSame('0', Toplist::label(1, 'chat', '0'), 'a title "0" is a title');
    }
}
