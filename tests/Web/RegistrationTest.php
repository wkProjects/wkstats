<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\Response;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/**
 * Registration (/anmelden). The chat is looked up at the fake Webkicks in tests/Support/router.php:
 * "gibtsnicht…" doesn't exist, "gesperrt…" is blocked, everything else exists.
 */
final class RegistrationTest extends WebTestCase
{
    protected function setUp(): void
    {
        TestDatabase::reset();   // registrations change the data
        parent::setUp();
    }

    /** @param array<string, string> $fields */
    private function register(array $fields): Response
    {
        return $this->browser->post('anmelden', $fields + [
            'nickname' => 'neu', 'chatserver' => '1', 'chatname' => 'neuerchat', 'passwort1' => 'geheim1234', 'passwort2' => 'geheim1234', 'agb' => 'ack',
        ]);
    }

    private function assertRejected(Response $response, string $message): void
    {
        $this->assertClean($response);
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString($message, $response->body);
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_nick = 'neu'"), 'no account created');
    }

    public function testForm(): void
    {
        $response = $this->browser->get('anmelden');
        $this->assertOk($response);
        $this->assertStringContainsString('<form action="/anmelden" method="post"', $response->body);
    }

    public function testRegisterLogsIn(): void
    {
        $chats = (int)TestDatabase::row("SELECT s_chats FROM stats WHERE s_server = '2'")['s_chats'];
        $response = $this->register(['chatserver' => '2', 'chatname' => 'https://server2.webkicks.de/neuerchat/', 'email' => 'neu@example.org']);
        $this->assertClean($response);
        $this->assertSame(303, $response->status);
        $this->assertSame('/', $response->header('Location'));

        $row = TestDatabase::row("SELECT u_server, u_chat, u_mail, u_embed_key <> '' AS has_key FROM userData WHERE u_nick = 'neu'");
        $this->assertSame(['u_server' => 2, 'u_chat' => 'neuerchat', 'u_mail' => 'neu@example.org', 'has_key' => 1], $row);
        $this->assertSame($chats + 1, (int)TestDatabase::row("SELECT s_chats FROM stats WHERE s_server = '2'")['s_chats']);

        // Logged in right away; no logins yet, so the welcome notice shows the way to the counting script
        $start = $this->browser->get('/')->body;
        $this->assertStringContainsString('Willkommen neu', $start);
        $this->assertStringContainsString('Herzlich willkommen', $start);
        $this->assertStringContainsString('Du bist schon eingeloggt!', $this->browser->get('anmelden')->body);
    }

    public function testInputIsKeptOnErrors(): void
    {
        $response = $this->register(['passwort2' => 'anders1234', 'email' => 'neu@example.org']);
        $this->assertRejected($response, 'Die beiden Passwörter sind nicht identisch.');
        $this->assertStringContainsString('value="neuerchat"', $response->body);
        $this->assertStringContainsString('value="neu@example.org"', $response->body);
        $this->assertStringNotContainsString('geheim1234', $response->body, 'passwords are not sent back');
    }

    public function testInvalidInput(): void
    {
        $this->assertRejected($this->register(['chatname' => 'a/b']), 'Das ist kein gültiger Chatname.');
        $this->assertRejected($this->register(['chatname' => 'https://server2.webkicks.de/kaffee/']), 'Die Adresse gehört zu Server 2, ausgewählt ist aber Server 1.');
        $this->assertRejected($this->register(['nickname' => str_repeat('x', 21)]), 'höchstens 20 Zeichen');
        $this->assertRejected($this->register(['passwort1' => 'kurz', 'passwort2' => 'kurz']), 'mindestens 8 Zeichen');
        $this->assertRejected($this->register(['email' => 'keine-adresse']), 'kein gültiges Format');
        $this->assertRejected($this->register(['agb' => '']), 'Nutzungsbedingungen akzeptieren');
    }

    public function testTakenNicknameAddressAndChat(): void
    {
        $this->assertRejected($this->register(['nickname' => TestDatabase::NICK]), 'Der Nickname ist bereits vergeben.');
        $this->assertRejected($this->register(['email' => 'tester@example.org']), 'Diese E-Mail-Adresse wird bereits verwendet.');
        $this->assertRejected($this->register(['chatname' => 'testchat']), 'Für diesen Chat gibt es schon einen Account.');
    }

    public function testChatMustExistAtWebkicks(): void
    {
        $this->assertRejected($this->register(['chatname' => 'gibtsnicht']), 'Diesen Chat gibt es bei Webkicks nicht.');
        $this->assertRejected($this->register(['chatname' => 'gesperrt']), 'Dieser Chat ist bei Webkicks gesperrt.');
    }

    public function testOldUrlRedirects(): void
    {
        $this->assertSame('/anmelden', $this->browser->get('anmelden.php')->header('Location'));
    }

    public function testDatabaseRejectsInvalidChatNames(): void
    {
        $this->expectException(\PDOException::class);
        TestDatabase::pdo()->exec("INSERT INTO userData (u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_desc, u_embed_key) VALUES ('kaputt', 1, 'kaffee/', 'x', '', 0, '', 'k-kaputt')");
    }
}
