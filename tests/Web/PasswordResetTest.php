<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

final class PasswordResetTest extends WebTestCase
{
    public function testRequestIsQueuedAndProcessedByCron(): void
    {
        $response = $this->browser->post('passwort', ['login' => TestDatabase::NICK]);
        $this->assertSame(303, $response->status, 'redirect after POST');
        $this->assertSame('/passwort?gesendet', $response->header('Location'));
        $this->assertNotNull(TestDatabase::row("SELECT r_id FROM resetRequests WHERE r_login = ?", [TestDatabase::NICK]));

        $sent = $this->browser->get('passwort?gesendet');
        $this->assertOk($sent);
        $this->assertStringContainsString('Falls ein Account', $sent->body);
        $this->assertStringNotContainsString('<form method="post" action="/passwort">', $sent->body);

        $this->runConsole('cron:password-resets');
        $this->assertNull(TestDatabase::row("SELECT r_id FROM resetRequests"));
        $this->assertNotNull(TestDatabase::row("SELECT u_reset_hash FROM userData WHERE u_id = ? AND u_reset_hash IS NOT NULL", [TestDatabase::USER_ID]));
    }

    public function testAFailedMailCanBeRequestedAgainRightAway(): void
    {
        TestDatabase::run("UPDATE userData SET u_reset_hash = NULL, u_reset_expires = NULL");
        $this->browser->post('passwort', ['login' => TestDatabase::NICK]);
        // Nothing listens on port 1: the mail server can't be reached
        [$exit, $output] = $this->server->runConsoleWith(['MAILER_DSN' => 'smtp://127.0.0.1:1'], 'cron:password-resets');
        $this->assertSame(1, $exit, 'a failed mail fails the run');
        $this->assertStringContainsString('1 Mail(s) nicht verschickt', $output);
        $this->assertStringContainsString('mail for u_id ' . TestDatabase::USER_ID . ' failed', $this->server->newErrors());
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_id = ? AND (u_reset_hash IS NOT NULL OR u_reset_expires IS NOT NULL)", [TestDatabase::USER_ID]), 'no link nobody got');

        // Asked again at once: no RESEND_AFTER wait, since no link went out
        $this->browser->post('passwort', ['login' => TestDatabase::NICK]);
        $this->assertStringContainsString('1 Mail(s) verschickt', $this->runConsole('cron:password-resets'));
        $this->assertNotNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_id = ? AND u_reset_hash IS NOT NULL", [TestDatabase::USER_ID]));
    }

    public function testOnlyOneRunAtATime(): void
    {
        TestDatabase::run("UPDATE userData SET u_reset_hash = NULL, u_reset_expires = NULL");
        $this->browser->post('passwort', ['login' => TestDatabase::NICK]);
        // A run that isn't finished holds the lock
        $lock = TestDatabase::value("SELECT CONCAT(DATABASE(), '.password-resets')");
        $this->assertSame(1, TestDatabase::value('SELECT GET_LOCK(?, 0)', [$lock]));
        try {
            $this->assertSame('', $this->runConsole('cron:password-resets'));
            $this->assertNotNull(TestDatabase::row("SELECT r_id FROM resetRequests WHERE r_login = ?", [TestDatabase::NICK]), 'left for the run that holds the lock');
        } finally {
            TestDatabase::value('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        $this->assertStringContainsString('1 Mail(s) verschickt', $this->runConsole('cron:password-resets'));
        $this->assertNull(TestDatabase::row("SELECT r_id FROM resetRequests"));
    }

    public function testSameAnswerForUnknownAccounts(): void
    {
        $known = $this->browser->post('passwort', ['login' => TestDatabase::NICK]);
        $unknown = $this->browser->post('passwort', ['login' => 'niemand@example.org']);
        $this->assertSame([$known->status, $known->header('Location'), $known->body], [$unknown->status, $unknown->header('Location'), $unknown->body]);
    }

    public function testEmptyRequestShowsError(): void
    {
        $queued = fn (): int => (int)TestDatabase::value("SELECT COUNT(*) AS n FROM resetRequests");
        $before = $queued();
        $response = $this->browser->post('passwort', ['login' => '  ']);
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('Bitte gib deinen Nickname', $response->body);
        $this->assertStringContainsString('<form method="post" action="/passwort">', $response->body);
        $this->assertSame($before, $queued(), 'nothing queued');
    }

    public function testSetNewPasswordWithLink(): void
    {
        $token = bin2hex(random_bytes(32));
        TestDatabase::pdo()->prepare("UPDATE userData SET u_reset_hash = ?, u_reset_expires = ? WHERE u_id = ?")
            ->execute([hash('sha256', $token), time() + 3600, TestDatabase::OTHER_USER_ID]);

        $this->assertOk($form = $this->browser->get("passwort/$token"));
        $this->assertStringContainsString('Hallo ' . TestDatabase::OTHER_NICK, $form->body);
        $this->assertStringContainsString('action="/passwort/' . $token . '"', $form->body);

        $tooShort = $this->browser->post("passwort/$token", ['passwort1' => 'kurz', 'passwort2' => 'kurz']);
        $this->assertSame(422, $tooShort->status);
        $this->assertStringContainsString('mindestens 8 Zeichen', $tooShort->body);

        $mismatch = $this->browser->post("passwort/$token", ['passwort1' => 'neuespasswort', 'passwort2' => 'anderespasswort']);
        $this->assertSame(422, $mismatch->status);
        $this->assertStringContainsString('nicht identisch', $mismatch->body);

        $done = $this->browser->post("passwort/$token", ['passwort1' => 'neuespasswort', 'passwort2' => 'neuespasswort']);
        $this->assertSame(303, $done->status);
        $this->assertSame('/passwort?gespeichert', $done->header('Location'));
        $this->assertStringContainsString('Dein neues Passwort ist gespeichert', $this->browser->get('passwort?gespeichert')->body);
        $this->assertSame(302, $this->browser->login(TestDatabase::OTHER_NICK, 'neuespasswort')->status);

        // The link works only once
        $again = $this->browser->get("passwort/$token");
        $this->assertSame(404, $again->status);
        $this->assertStringContainsString('ungültig oder abgelaufen', $again->body);
        $this->assertSame(404, $this->browser->post("passwort/$token", ['passwort1' => 'nochmal1234', 'passwort2' => 'nochmal1234'])->status);
    }

    public function testMalformedAndExpiredLinks(): void
    {
        $this->assertStringContainsString('ungültig oder abgelaufen', $this->browser->get('passwort/kein-token')->body);

        $token = bin2hex(random_bytes(32));
        TestDatabase::pdo()->prepare("UPDATE userData SET u_reset_hash = ?, u_reset_expires = ? WHERE u_id = ?")
            ->execute([hash('sha256', $token), time() - 1, TestDatabase::OTHER_USER_ID]);
        $this->assertSame(404, $this->browser->get("passwort/$token")->status);
    }
}
