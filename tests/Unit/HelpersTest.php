<?php

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscapesHtmlAndQuotes(): void
    {
        $this->assertSame('&lt;b&gt;&quot;x&#039;', e('<b>"x\''));
    }

    public function testKeepsExistingEntities(): void
    {
        // Older rows were stored entity-encoded; escaping them again would show "&amp;amp;"
        $this->assertSame('a &amp; b', e('a &amp; b'));
        $this->assertSame('Tom &amp; Jerry', e('Tom & Jerry'));
    }

    public function testAcceptsNonStrings(): void
    {
        $this->assertSame('42', e(42));
        $this->assertSame('', e(null));
    }
}
