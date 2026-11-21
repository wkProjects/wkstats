<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

final class PasswordResetTest extends WebTestCase
{
    public function testRequestIsQueuedAndProcessedByCron(): void
    {
        $response = $this->browser->post('passwort.php', ['login' => TestDatabase::NICK]);
        $this->assertOk($response);
        $this->assertStringContainsString('Falls ein Account', $response->body);
        $this->assertNotNull(TestDatabase::row("SELECT r_id FROM resetRequests WHERE r_login = ?", [TestDatabase::NICK]));

        $this->runCron('password_resets.php');
        $this->assertNull(TestDatabase::row("SELECT r_id FROM resetRequests"));
        $this->assertNotNull(TestDatabase::row("SELECT u_reset_hash FROM userData WHERE u_id = ? AND u_reset_hash IS NOT NULL", [TestDatabase::USER_ID]));
    }

    public function testSameAnswerForUnknownAccounts(): void
    {
        $known = $this->browser->post('passwort.php', ['login' => TestDatabase::NICK]);
        $unknown = $this->browser->post('passwort.php', ['login' => 'niemand@example.org']);
        $this->assertSame(strip_tags($known->body), strip_tags($unknown->body));
    }

    public function testSetNewPasswordWithLink(): void
    {
        $token = bin2hex(random_bytes(32));
        TestDatabase::pdo()->prepare("UPDATE userData SET u_reset_hash = ?, u_reset_expires = ? WHERE u_id = ?")
            ->execute([hash('sha256', $token), time() + 3600, TestDatabase::OTHER_USER_ID]);

        $this->assertOk($form = $this->browser->get("passwort.php?token=$token"));
        $this->assertStringContainsString('Hallo ' . TestDatabase::OTHER_NICK, $form->body);

        $tooShort = $this->browser->post("passwort.php?token=$token", ['passwort1' => 'kurz', 'passwort2' => 'kurz']);
        $this->assertStringContainsString('mindestens 8 Zeichen', $tooShort->body);

        $this->assertOk($done = $this->browser->post("passwort.php?token=$token", ['passwort1' => 'neuespasswort', 'passwort2' => 'neuespasswort']));
        $this->assertStringContainsString('Dein neues Passwort ist gespeichert', $done->body);
        $this->assertSame(302, $this->browser->login(TestDatabase::OTHER_NICK, 'neuespasswort')->status);

        // The link works only once
        $this->assertStringContainsString('ungültig oder abgelaufen', $this->browser->get("passwort.php?token=$token")->body);
    }
}
