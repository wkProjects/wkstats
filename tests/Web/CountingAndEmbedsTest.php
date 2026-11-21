<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** The URLs that chats embed: counting script, text output and graphic. */
final class CountingAndEmbedsTest extends WebTestCase
{
    private static function key(): string
    {
        return md5(TestDatabase::NICK . '%1%testchat');
    }

    public function testCountsLoginFromChat(): void
    {
        $before = (int)TestDatabase::row("SELECT COUNT(*) AS n FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID])['n'];
        $response = $this->browser->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertOk($response);
        $this->assertStringContainsString('Status: Gültig', $response->body);
        $after = (int)TestDatabase::row("SELECT COUNT(*) AS n FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID])['n'];
        $this->assertSame($before + 1, $after);

        // Same nickname again within 30 minutes: stored, but not valid
        $again = $this->browser->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertStringContainsString('Status: Ungültig', $again->body);
    }

    public function testWithoutChatRefererServesTheCountScript(): void
    {
        $response = $this->browser->get('__count.php', ['Sec-Fetch-Dest' => 'iframe']);
        $this->assertOk($response);
        $this->assertStringContainsString('countframe.js', $response->body);
    }

    public function testTextOutput(): void
    {
        $response = $this->browser->get('textausgabe.php?u=' . self::key() . '&mode=all');
        $this->assertOk($response);
        $expected = TestDatabase::row("SELECT COUNT(*) AS n FROM logins WHERE l_valid = 1 AND l_u_id = ?", [TestDatabase::USER_ID])['n'];
        $this->assertSame("document.write('$expected');", trim($response->body));
        $this->assertStringContainsString('Ungültiger Chat', $this->browser->get('textausgabe.php?u=nope&mode=all')->body);
    }

    public function testGraphic(): void
    {
        $response = $this->browser->get('graphic/mystats.php?u=' . self::key() . '&s=blau');
        $this->assertClean($response);
        $this->assertSame(200, $response->status);
        $this->assertSame('image/png', $response->header('Content-Type'));
        $this->assertNotFalse(@imagecreatefromstring($response->body), 'valid image');
    }
}
