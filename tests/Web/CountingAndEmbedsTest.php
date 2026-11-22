<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\Browser;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** The URLs that chats embed: counting script, text output and graphic. */
final class CountingAndEmbedsTest extends WebTestCase
{
    private static function key(): string
    {
        return md5(TestDatabase::NICK . '%1%testchat');
    }

    public function testStoredKeysMatchTheOldFormulaAndUseTheIndex(): void
    {
        // The migration fills u_embed_key with MD5(CONCAT_WS(...)); new accounts get Embed::key()
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_embed_key <> MD5(CONCAT_WS('%', u_nick, u_server, u_chat))"));
        $plan = TestDatabase::row("EXPLAIN SELECT u_id FROM userData WHERE u_embed_key = ?", [self::key()]);
        $this->assertSame('embed_key', $plan['key']);
    }

    public function testChatCountsAreAnsweredFromTheIndex(): void
    {
        // Embed::counts() and the other per-chat statistics must not read rows (migrations/2026-11-22-logins-indexes.sql)
        $plan = TestDatabase::row("EXPLAIN SELECT COUNT(*), SUM(l_gast = 0), SUM(l_timestamp >= FROM_UNIXTIME(?)) FROM logins WHERE l_valid = 1 AND l_u_id = ?", [time(), TestDatabase::USER_ID]);
        $this->assertSame('chat_stats', $plan['key']);
        $this->assertStringContainsString('Using index', (string)$plan['Extra']);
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

        // From another browser (no wkcount cookie) only the time check on l_timestamp catches it
        $other = (new Browser($this->server))->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertStringContainsString('Status: Ungültig', $other->body);
        $this->assertStringContainsString('Status: Gültig', (new Browser($this->server))->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling2/', 'Sec-Fetch-Dest' => 'script'])->body, 'other nickname counts');
    }

    public function testWithoutChatRefererServesTheCountScript(): void
    {
        $response = $this->browser->get('__count.php', ['Sec-Fetch-Dest' => 'iframe']);
        $this->assertOk($response);
        $this->assertStringContainsString('countframe.js', $response->body);
    }

    public function testTextOutput(): void
    {
        $sql = "SELECT COUNT(*) AS n FROM logins WHERE l_valid = 1 AND l_u_id = ?";
        $today = " AND l_timestamp >= CURRENT_DATE()";
        $variants = [
            'mode=all' => $sql,
            'mode=reg' => "$sql AND l_gast = 0",
            'mode=guest' => "$sql AND l_gast = 1",
            'mode=all&today=today' => $sql . $today,
            'mode=reg&today=today' => "$sql AND l_gast = 0" . $today,
            'mode=guest&today=today' => "$sql AND l_gast = 1" . $today,
        ];
        foreach ($variants as $query => $countSql) {
            $response = $this->browser->get('textausgabe.php?u=' . self::key() . '&' . $query);
            $this->assertOk($response, $query);
            $expected = TestDatabase::row($countSql, [TestDatabase::USER_ID])['n'];
            $this->assertSame("document.write('$expected');", trim($response->body), $query);
            $this->assertSame('public, max-age=60', $response->header('Cache-Control'), $query);
        }
        $this->assertStringContainsString('Ungültiger Chat', $this->browser->get('textausgabe.php?u=nope&mode=all')->body);
    }

    public function testGraphic(): void
    {
        $response = $this->browser->get('graphic/mystats.php?u=' . self::key() . '&s=blau');
        $this->assertClean($response);
        $this->assertSame(200, $response->status);
        $this->assertSame('image/png', $response->header('Content-Type'));
        $this->assertNotFalse(@imagecreatefromstring($response->body), 'valid image');
        $this->assertSame('public, max-age=60', $response->header('Cache-Control'));

        // Unknown key and missing colour still give an image ("Ungültiger Benutzer!")
        $unknown = $this->browser->get('graphic/mystats.php?u=' . str_repeat('0', 32));
        $this->assertClean($unknown);
        $this->assertSame('image/png', $unknown->header('Content-Type'));
    }
}
