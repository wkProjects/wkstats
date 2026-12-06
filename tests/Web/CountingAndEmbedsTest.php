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

    public function testOnlyACountedLoginStartsTheNicknameCooldown(): void
    {
        // Counted at 12:00, not counted at 12:20: at 12:31 the nickname counts again
        $insert = "INSERT INTO logins (l_u_id, l_server, l_cid, l_user, l_gast, l_timestamp, l_valid) VALUES (?, 1, 'testchat', 'Wieder', 0, NOW() - INTERVAL ? MINUTE, ?)";
        TestDatabase::run($insert, [TestDatabase::USER_ID, 31, 1]);
        TestDatabase::run($insert, [TestDatabase::USER_ID, 11, 0]);
        $response = (new Browser($this->server))->get('__count.php', ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Wieder/', 'Sec-Fetch-Dest' => 'script']);
        $this->assertStringContainsString('Status: Gültig', $response->body);
    }

    public function testNicknameCooldownReadsOnlyTheNicknamesLogins(): void
    {
        // A busy chat: with only the test data's few logins, every index looks as good to the optimizer
        TestDatabase::run("INSERT INTO logins (l_u_id, l_server, l_cid, l_user, l_gast, l_timestamp, l_valid)
            SELECT ?, 1, 'testchat', CONCAT('Viele', seq % 50), 0, NOW() - INTERVAL seq MINUTE, 1 FROM seq_1_to_2000", [TestDatabase::USER_ID]);
        try {
            TestDatabase::run("ANALYZE TABLE logins");
            $sql = "SELECT 1 FROM logins WHERE l_u_id = ? AND l_user = ? AND l_valid = 1 AND l_timestamp >= NOW() - INTERVAL 1800 SECOND LIMIT 1";
            $plan = TestDatabase::row("EXPLAIN $sql", [TestDatabase::USER_ID, 'Alice']) ?? [];
            $this->assertSame('nickname_cooldown', $plan['key']);
            $this->assertStringContainsString('Using index', (string)$plan['Extra']);
        } finally {
            TestDatabase::run("DELETE FROM logins WHERE l_user LIKE 'Viele%'");
        }
    }

    public function testSameNicknameFromSeveralBrowsersAtOnceCountsOnce(): void
    {
        $count = fn (): array => [new Browser($this->server), 'GET', '__count.php', [], ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Zugleich/', 'Sec-Fetch-Dest' => 'script']];
        $responses = Browser::atOnce([$count(), $count(), $count(), $count()]);
        $valid = array_filter($responses, fn ($r): bool => str_contains($r->body, 'Status: Gültig'));
        $this->assertCount(1, $valid);
        $this->assertSame(
            ['stored' => 4, 'valid' => 1],
            TestDatabase::row("SELECT COUNT(*) AS stored, COUNT(NULLIF(l_valid, 0)) AS valid FROM logins WHERE l_u_id = ? AND l_user = 'Zugleich'", [TestDatabase::USER_ID]),
        );
    }

    public function testLoginDuringAccountDeletionDoesNotKeepItsNickname(): void
    {
        TestDatabase::run("INSERT INTO userData (u_id, u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_desc, u_embed_key) VALUES (90, 'geht', 3, 'gehtweg', 'x', '', 0, '', 'k-geht')");
        // What Accounts::delete() does, with the transaction held open while a login of the chat arrives
        $pdo = TestDatabase::pdo();
        $pdo->beginTransaction();
        $pdo->exec("DELETE FROM userData WHERE u_id = 90");
        $pdo->exec("UPDATE logins SET l_u_id = 0, l_cid = '', l_user = '' WHERE l_u_id = 90");
        $finish = (new Browser($this->server))->begin('__count.php', ['Referer' => 'https://server3.webkicks.de/gehtweg/chat_st/Spaet/', 'Sec-Fetch-Dest' => 'script']);
        usleep(500_000);   // the request reaches the account lookup and waits
        $pdo->commit();

        $this->assertStringContainsString('Status: Ungültig', $finish()->body);
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = 90 OR l_user = 'Spaet' OR l_cid = 'gehtweg'"));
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
