<?php

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Toplist;

final class ToplistTest extends TestCase
{
    public function testChatUrlUsesOwnPageWhenValid(): void
    {
        $this->assertSame('https://example.org/?a=1&amp;b=2', Toplist::chatUrl(1, 'chat', 'https://example.org/?a=1&b=2'));
    }

    public function testChatUrlFallsBackToWebkicksForInvalidPages(): void
    {
        $this->assertSame('https://server2.webkicks.de/mein-chat/', Toplist::chatUrl(2, 'mein-chat', 'javascript:alert(1)'));
        $this->assertSame('https://server2.webkicks.de/a%20b/', Toplist::chatUrl('2', 'a b'));
    }

    public function testTitleAndNameAreEscaped(): void
    {
        $this->assertSame('&lt;b&gt;Titel&lt;/b&gt;', Toplist::chatTitle(1, 'chat', '<b>Titel</b>'));
        $this->assertSame('server1 / chat', Toplist::chatName(1, 'chat'));
    }
}
