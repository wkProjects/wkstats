<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** Registration (anmelden.php): only the cases rejected before the chat is looked up at Webkicks. */
final class RegistrationTest extends WebTestCase
{
    /** @param array<string, string> $fields */
    private function register(array $fields): string
    {
        $response = $this->browser->post('anmelden.php', $fields + [
            'nickname' => 'neu', 'chatserver' => '1', 'passwort1' => 'geheim1234', 'passwort2' => 'geheim1234', 'agb' => 'ack',
        ]);
        $this->assertOk($response);
        return $response->body;
    }

    public function testInvalidChatNameIsRejected(): void
    {
        $this->assertStringContainsString('Der Chat konnte nicht gefunden werden!', $this->register(['chatname' => 'a/b']));
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_nick = 'neu'"));
    }

    public function testAddressOnAnotherServerIsRejected(): void
    {
        $body = $this->register(['chatname' => 'https://server2.webkicks.de/kaffee/']);
        $this->assertStringContainsString('Die Adresse gehört zu Server 2, ausgewählt ist aber Server 1!', $body);
    }

    public function testDatabaseRejectsInvalidChatNames(): void
    {
        $this->expectException(\PDOException::class);
        TestDatabase::pdo()->exec("INSERT INTO userData (u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_desc, u_embed_key) VALUES ('kaputt', 1, 'kaffee/', 'x', '', 0, '', 'k-kaputt')");
    }
}
