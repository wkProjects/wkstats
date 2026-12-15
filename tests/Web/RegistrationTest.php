<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkStats\Accounts;
use WkStats\Tests\Support\Browser;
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
        $this->assertNull(TestDatabase::row("SELECT id FROM users WHERE nick = 'neu'"), 'no account created');
    }

    public function testForm(): void
    {
        $response = $this->browser->get('anmelden');
        $this->assertOk($response);
        $this->assertStringContainsString('<form action="/anmelden" method="post"', $response->body);
    }

    public function testRegisterLogsIn(): void
    {
        $response = $this->register(['nickname' => " \tneu\n", 'chatserver' => '2', 'chatname' => 'https://server2.webkicks.de/neuerchat/', 'email' => 'neu@example.org']);
        $this->assertClean($response);
        $this->assertSame(303, $response->status);
        $this->assertSame('/', $response->header('Location'));

        $row = TestDatabase::row("SELECT server, chat, mail, embed_key <> '' AS has_key FROM users u JOIN user_chats uc ON u.id = uc.user_id JOIN chats c ON c.id = uc.chat_id AND c.master_id = u.id WHERE nick = 'neu'");
        $this->assertSame(['server' => 2, 'chat' => 'neuerchat', 'mail' => 'neu@example.org', 'has_key' => 1], $row);

        $this->assertNotNull(TestDatabase::value("SELECT last_login FROM users WHERE nick = 'neu'"));
        $this->assertSame(['user_id' => 3, 'chat_id' => 103], TestDatabase::row('SELECT user_id, chat_id FROM user_chats WHERE user_id = 3'));

        // Logged in right away; no logins yet, so the welcome notice shows the way to the counting script
        $start = $this->browser->get('/')->body;
        $this->assertStringContainsString('Willkommen neu', $start);
        $this->assertStringContainsString('server2 / neuerchat', $start);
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

    public function testRegistrationsAtTheSameTime(): void
    {
        // Two workers of the test server for the registrations, the others for the fake Webkicks they ask
        $register = fn (array $fields): array => [new Browser($this->server), 'POST', 'anmelden', $fields + [
            'chatserver' => '1', 'passwort1' => 'geheim1234', 'passwort2' => 'geheim1234', 'agb' => 'ack', 'email' => '',
        ], []];
        $cases = [
            'chatname' => [['nickname' => 'erster', 'chatname' => 'kaffee'], ['nickname' => 'zweiter', 'chatname' => 'Kaffee'], Accounts::TAKEN['chat']],
            'nickname' => [['nickname' => 'gleich', 'chatname' => 'kaffee2'], ['nickname' => 'Gleich', 'chatname' => 'kaffee3'], Accounts::TAKEN['nick']],
            'email' => [['nickname' => 'mail1', 'chatname' => 'kaffee4', 'email' => 'x@example.org'], ['nickname' => 'mail2', 'chatname' => 'kaffee5', 'email' => 'X@example.org'], Accounts::TAKEN['mail']],
        ];
        foreach ($cases as $field => [$first, $second, $message]) {
            $responses = Browser::atOnce([$register($first), $register($second)]);
            $statuses = array_map(fn (Response $r): int => $r->status, $responses);
            sort($statuses);
            $this->assertSame([303, 422], $statuses, "one account per {$field}, the other one is told why");
            foreach ($responses as $response) {
                $this->assertClean($response);
                if ($response->status === 422) {
                    $this->assertStringContainsString($message, $response->body);
                }
            }
        }
        $this->assertSame(5, TestDatabase::value('SELECT COUNT(*) FROM chats'));
        $this->assertSame(5, TestDatabase::value('SELECT COUNT(*) FROM user_chats'));
        $this->assertSame(3, TestDatabase::value("SELECT COUNT(*) FROM users WHERE nick IN ('erster', 'zweiter', 'gleich', 'mail1', 'mail2')"));
    }

    public function testAnyNumberOfAccountsWithoutAddress(): void
    {
        $this->assertSame(303, $this->register(['email' => ''])->status);
        $this->assertSame(303, (new Browser($this->server))->post('anmelden', [
            'nickname' => 'nochwer', 'chatserver' => '1', 'chatname' => 'nochein', 'email' => '', 'passwort1' => 'geheim1234', 'passwort2' => 'geheim1234', 'agb' => 'ack',
        ])->status);
        $this->assertSame(3, TestDatabase::value("SELECT COUNT(*) FROM users WHERE mail = ''"));
    }

    public function testChatNameIsStoredInLowerCase(): void
    {
        // Webkicks answers https://server1.webkicks.de/NeuerChat (no slash) with 404: asked in lower case, it exists
        $this->assertSame(303, $this->register(['chatname' => 'https://server1.webkicks.de/NeuerChat/'])->status);
        $row = TestDatabase::row("SELECT chat, embed_key FROM users u JOIN user_chats uc ON u.id = uc.user_id JOIN chats c ON c.id = uc.chat_id AND c.master_id = u.id WHERE nick = 'neu'");
        $this->assertNotNull($row);
        $this->assertSame('neuerchat', $row['chat']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $row['embed_key']);
        $this->assertNotSame(md5('neu%1%neuerchat'), $row['embed_key']);
        $this->assertStringContainsString('textausgabe/' . $row['embed_key'] . '/all', $this->browser->get('codes')->body);
        $this->assertSame("document.write('0');", $this->browser->get('textausgabe/' . $row['embed_key'] . '/all')->body);
    }

    public function testChatMustExistAtWebkicks(): void
    {
        $this->assertRejected($this->register(['chatname' => 'gibtsnicht']), 'Diesen Chat gibt es bei Webkicks nicht.');
        $this->assertRejected($this->register(['chatname' => 'gesperrt']), 'Dieser Chat ist bei Webkicks gesperrt.');
    }

    public function testDatabaseRejectsInvalidChatNames(): void
    {
        $this->expectException(\PDOException::class);
        TestDatabase::pdo()->exec("INSERT INTO chats (master_id, server, chat, counting_since, embed_key) VALUES (1, 1, 'kaffee/', 0, 'k-kaputt')");
    }
}
