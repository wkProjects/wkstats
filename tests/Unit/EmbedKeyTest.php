<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Embed;

final class EmbedKeyTest extends TestCase
{
    public function testKeyIsTheOldMd5Format(): void
    {
        // Embedded URLs in chats use exactly this: MD5(CONCAT_WS('%', nick, server, chat))
        $this->assertSame(md5('tester%1%testchat'), Embed::key('tester', 1, 'testchat'));
        $this->assertSame(md5('tester%1%testchat'), Embed::key('tester', '1', 'testchat'));
    }
}
