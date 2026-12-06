<?php

declare(strict_types=1);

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
        // The accounts from before the embed keys got MD5(CONCAT_WS(...)) by hand in 2026; new accounts get Embed::key()
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_embed_key <> MD5(CONCAT_WS('%', u_nick, u_server, u_chat))"));
        $plan = TestDatabase::row("EXPLAIN SELECT u_id FROM userData WHERE u_embed_key = ?", [self::key()]) ?? [];
        $this->assertSame('embed_key', $plan['key']);
    }

    public function testChatCountsAreAnsweredFromTheIndex(): void
    {
        // Embed::counts() and the other per-chat statistics must not read rows (index chat_stats in schema.sql)
        $plan = TestDatabase::row("EXPLAIN SELECT COUNT(*), SUM(l_gast = 0), SUM(l_timestamp >= FROM_UNIXTIME(?)) FROM logins WHERE l_valid = 1 AND l_u_id = ?", [time(), TestDatabase::USER_ID]) ?? [];
        $this->assertSame('chat_stats', $plan['key']);
        $this->assertStringContainsString('Using index', (string)$plan['Extra']);
    }

    public function testCountsLoginFromChat(): void
    {
        $before = (int)TestDatabase::value("SELECT COUNT(*) AS n FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID]);
        $response = $this->browser->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertOk($response);
        $this->assertStringContainsString('Status: Gültig', $response->body);
        $after = (int)TestDatabase::value("SELECT COUNT(*) AS n FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID]);
        $this->assertSame($before + 1, $after);

        // Same nickname again within 30 minutes: stored, but not valid
        $again = $this->browser->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertStringContainsString('Status: Ungültig', $again->body);

        // From another browser (no wkcount cookie) only the time check on l_timestamp catches it
        $other = (new Browser($this->server))->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertStringContainsString('Status: Ungültig', $other->body);
        $this->assertStringContainsString('Status: Gültig', (new Browser($this->server))->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Neuling2/', 'Sec-Fetch-Dest' => 'script'])->body, 'other nickname counts');
    }

    public function testCountsTheAddressSentByTheFallbackScript(): void
    {
        // resources/count/countscript.js: the browser sent only the chat server, the script the address up to the nickname
        $response = $this->browser->get(
            '__count.php?referrer=' . base64_encode('https://server1.webkicks.de/testchat/chatstream/Ersatz/'),
            ['Referer' => 'https://server1.webkicks.de/', 'Sec-Fetch-Dest' => 'script'],
        );
        $this->assertStringContainsString('Status: Gültig', $response->body);
        $this->assertNotNull(TestDatabase::row("SELECT 1 FROM logins WHERE l_u_id = ? AND l_user = 'Ersatz' AND l_gast = 0", [TestDatabase::USER_ID]));
    }

    public function testTheFallbackScriptSendsNothingAfterTheNickname(): void
    {
        $script = $this->browser->get('__count.php', ['Sec-Fetch-Dest' => 'script'])->body;
        $this->assertStringContainsString("referrerPolicy = 'origin'", $script);
        $this->assertStringContainsString('btoa(login[0])', $script);
        $this->assertStringNotContainsString('btoa(window.location.href)', $script);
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
            'all' => $sql,
            'reg' => "$sql AND l_gast = 0",
            'guest' => "$sql AND l_gast = 1",
            'all/today/' => $sql . $today,
            'reg/today' => "$sql AND l_gast = 0" . $today,
            'guest/today/' => "$sql AND l_gast = 1" . $today,
        ];
        foreach ($variants as $path => $countSql) {
            $response = $this->browser->get('textausgabe/' . self::key() . '/' . $path);
            $this->assertOk($response, $path);
            $expected = TestDatabase::value($countSql, [TestDatabase::USER_ID]);
            $this->assertSame("document.write('$expected');", $response->body, $path);
            $this->assertSame('text/javascript; charset=utf-8', $response->header('Content-Type'), $path);
            $this->assertSame('public, max-age=60', $response->header('Cache-Control'), $path);
        }

        $unknown = $this->browser->get('textausgabe/' . str_repeat('0', 32) . '/all');
        $this->assertSame("document.write('Ungültiger Chat!');", $unknown->body);
        $this->assertNull($unknown->header('Cache-Control'));
    }

    public function testTextOutputAcceptsWhatTheOldRewriteRulesDid(): void
    {
        $key = self::key();
        $total = TestDatabase::value("SELECT COUNT(*) AS n FROM logins WHERE l_valid = 1 AND l_u_id = ?", [TestDatabase::USER_ID]);
        $regs = TestDatabase::value("SELECT COUNT(*) AS n FROM logins WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0", [TestDatabase::USER_ID]);
        $today = TestDatabase::value("SELECT COUNT(*) AS n FROM logins WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE()", [TestDatabase::USER_ID]);
        // [path, expected number]: any case, anything after the mode or "/today" ignored
        $cases = [
            ["Textausgabe/$key/ALL", $total],
            ["textausgabe/$key/Reg/", $regs],
            ["textausgabe/$key/all/whatever", $total],
            ["textausgabe/$key/allx", $total],
            ["textausgabe/$key/all/today/x", $today],
        ];
        foreach ($cases as [$path, $expected]) {
            $response = $this->browser->get($path);
            $this->assertOk($response, $path);
            $this->assertSame("document.write('$expected');", $response->body, $path);
        }
        $this->assertSame(404, $this->browser->get("textausgabe/$key/foo")->status);
        $this->assertSame(404, $this->browser->get("textausgabe/$key")->status);
        $this->assertSame(404, $this->browser->get('textausgabe.php?u=' . $key . '&mode=all')->status, 'old script is gone');
    }

    public function testGraphic(): void
    {
        foreach (['_blau.png', '.png'] as $suffix) {
            $response = $this->browser->get('graphic/' . self::key() . $suffix);
            $this->assertClean($response, $suffix);
            $this->assertSame(200, $response->status, $suffix);
            $this->assertSame('image/png', $response->header('Content-Type'), $suffix);
            $image = @imagecreatefromstring($response->body);
            $this->assertNotFalse($image, "$suffix: valid image");
            $this->assertSame([250, 100], [imagesx($image), imagesy($image)], $suffix);
            $this->assertSame('public, max-age=60', $response->header('Cache-Control'), $suffix);
        }
        // Different colours give different images; an unknown colour falls back to aqua
        $aqua = $this->browser->get('graphic/' . self::key() . '_aqua.png')->body;
        $this->assertNotSame($aqua, $this->browser->get('graphic/' . self::key() . '_schwarz.png')->body);
        $this->assertSame($aqua, $this->browser->get('graphic/' . self::key() . '_gibtsnicht.png')->body);

        // Unknown key still gives an image ("Ungültiger Benutzer!"), not cached
        $unknown = $this->browser->get('graphic/' . str_repeat('0', 32) . '_blau.png');
        $this->assertClean($unknown);
        $this->assertSame('image/png', $unknown->header('Content-Type'));
        $this->assertNull($unknown->header('Cache-Control'));

        // Like the old rule: case-sensitive colour, nothing after .png
        $this->assertSame(404, $this->browser->get('graphic/' . self::key() . '_Blau.png')->status);
        $this->assertSame(404, $this->browser->get('graphic/' . self::key() . '_blau.png/x')->status);
    }
}
