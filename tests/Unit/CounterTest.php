<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Counter;

final class CounterTest extends TestCase
{
    public function testParsesChatFrameAddress(): void
    {
        $this->assertSame(['server' => 1, 'chat' => 'kaffee', 'guest' => false, 'user' => 'Nick'], Counter::parse('https://server1.webkicks.de/kaffee/chat_st/Nick/'));
        $this->assertSame(['server' => 4, 'chat' => 'kaffee', 'guest' => true, 'user' => 'Gast_1'], Counter::parse('https://server4.webkicks.de/kaffee/guest_stream/Gast_1/'));
    }

    public function testChatInLowerCase(): void
    {
        $this->assertSame('kaffee', Counter::parse('https://server1.webkicks.de/Kaffee/chat_st/Nick/')['chat'] ?? null);
    }

    public function testOnlyExistingServers(): void
    {
        $this->assertNull(Counter::parse('https://server0.webkicks.de/kaffee/chat_st/Nick/'));
        $this->assertNull(Counter::parse('https://server5.webkicks.de/kaffee/chat_st/Nick/'));
    }
}
