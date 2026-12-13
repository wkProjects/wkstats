<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkProjects\WebCore\Auth;
use WkStats\Accounts;
use WkStats\Tests\Support\Browser;
use WkStats\Tests\Support\Response;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** The profile page (/ucp). */
final class ProfileTest extends WebTestCase
{
    protected function setUp(): void
    {
        TestDatabase::reset();   // the tests change the password, reset the statistics and delete the account
        parent::setUp();
        $this->assertSame(302, $this->browser->login()->status);
    }

    /** @param array<string, string> $changes */
    private function save(array $changes): Response
    {
        $form = ['verify' => TestDatabase::PASSWORD, 'email' => 'tester@example.org', 'custom' => '', 'title' => '', 'cname' => '', 'style' => '0'];
        return $this->browser->submit('ucp', array_merge($form, $changes));
    }

    public function testSaveNeedsCsrfToken(): void
    {
        $before = TestDatabase::row("SELECT * FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]);
        $form = ['verify' => TestDatabase::PASSWORD, 'email' => 'neu@example.org', 'custom' => '', 'title' => 'Neu', 'cname' => '', 'style' => '0'];
        foreach ([[], ['token' => 'falsch'], ['token' => ['x']]] as $token) {
            $response = $this->browser->post('ucp', $form + $token);
            $this->assertClean($response);
            $this->assertSame(403, $response->status);
            $this->assertStringContainsString('Ungültige Anfrage', $response->body);
        }
        $this->assertSame($before, TestDatabase::row("SELECT * FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]), 'nothing saved');
    }

    public function testShowsCurrentValues(): void
    {
        $response = $this->browser->get('ucp');
        $this->assertOk($response);
        $this->assertStringContainsString('value="tester@example.org"', $response->body);
        $this->assertStringContainsString('value="Test &amp; Co"', $response->body);
        $this->assertStringContainsString('<option value="0" selected>Blau</option>', $response->body);
    }

    public function testOldEntityEncodedLoginPageIsShownDecoded(): void
    {
        TestDatabase::pdo()->prepare("UPDATE userData SET u_page = ? WHERE u_id = ?")->execute(['https://example.org/?a=1&amp;b=2', TestDatabase::USER_ID]);
        $this->assertStringContainsString('value="https://example.org/?a=1&amp;b=2"', $this->browser->get('ucp')->body);
    }

    public function testSave(): void
    {
        $response = $this->save(['title' => 'Neuer <b>Titel</b>', 'custom' => 'https://example.org/chat', 'style' => '2', 'invisible' => '1']);
        $this->assertClean($response);
        $this->assertSame(303, $response->status);
        $this->assertSame('/ucp?gespeichert', $response->header('Location'));
        $row = TestDatabase::row("SELECT u_title, u_page, u_style, u_invisible FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]);
        $this->assertSame(['u_title' => 'Neuer Titel', 'u_page' => 'https://example.org/chat', 'u_style' => 2, 'u_invisible' => 1], $row);

        $page = $this->browser->get('ucp?gespeichert');
        $this->assertStringContainsString('Neue Daten gespeichert!', $page->body);
        $this->assertStringContainsString('data-theme="green"', $page->body, 'new design used right away');
    }

    public function testChangePassword(): void
    {
        $second = new Browser($this->server);
        $this->assertSame(302, $second->login()->status);
        $this->assertOk($second->get('ucp'));
        $oldId = $this->browser->cookie('PHPSESSID');

        $this->assertSame(303, $this->save(['newpass1' => 'neuespasswort', 'newpass2' => 'neuespasswort'])->status);
        $this->assertNotSame($oldId, $this->browser->cookie('PHPSESSID'));
        $this->assertOk($this->browser->get('ucp'));
        $this->assertSame(403, $second->get('ucp')->status);

        $this->browser->logout();
        $this->assertSame(302, $this->browser->login(TestDatabase::NICK, 'neuespasswort')->status);
    }

    /** @return string the token of a reset link for the logged-in account, as cron:password-resets mails it */
    private function resetLink(): string
    {
        $token = bin2hex(random_bytes(32));
        TestDatabase::pdo()->prepare("UPDATE userData SET u_reset_hash = ?, u_reset_expires = ? WHERE u_id = ?")
            ->execute([hash('sha256', $token), time() + 3600, TestDatabase::USER_ID]);
        return $token;
    }

    public function testPasswordResetEndsAllSessions(): void
    {
        $second = new Browser($this->server);
        $this->assertSame(302, $second->login()->status);
        $token = $this->resetLink();
        $path = "passwort/{$token}";
        $this->assertSame(422, $this->browser->post($path, ['passwort1' => 'kurz', 'passwort2' => 'kurz'])->status);
        $this->assertOk($second->get('ucp'));

        $response = $this->browser->post($path, ['passwort1' => 'neuespasswort', 'passwort2' => 'neuespasswort']);
        $this->assertSame(303, $response->status);
        $this->assertSame(403, $this->browser->get('ucp')->status);
        $this->assertSame(403, $second->get('ucp')->status);
    }

    public function testChangingThePasswordEndsResetLinks(): void
    {
        $token = $this->resetLink();
        $this->assertSame(303, $this->save(['newpass1' => 'neuespasswort', 'newpass2' => 'neuespasswort'])->status);
        $this->assertSame(404, $this->browser->get("passwort/$token")->status);
        $this->assertSame(404, $this->browser->post("passwort/$token", ['passwort1' => 'altespasswort', 'passwort2' => 'altespasswort'])->status);
    }

    public function testChangingTheMailAddressEndsResetLinks(): void
    {
        $token = $this->resetLink();
        $this->assertSame(303, $this->save(['email' => 'neu@example.org'])->status);
        $this->assertSame(404, $this->browser->get("passwort/$token")->status);
    }

    public function testSavingWithoutNewPasswordKeepsPasswordAndResetLink(): void
    {
        $token = $this->resetLink();
        $hash = TestDatabase::value("SELECT u_pass FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]);
        $this->assertSame(303, $this->save(['title' => 'Neu'])->status);
        $this->assertSame($hash, TestDatabase::value("SELECT u_pass FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]));
        $this->assertOk($this->browser->get("passwort/$token"));
    }

    public function testRemovingTheMailAddressWorks(): void
    {
        $this->assertSame(303, $this->save(['email' => ''])->status);
        $this->assertSame('', TestDatabase::value("SELECT u_mail FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]));
    }

    public function testRejectsInvalidInputAndKeepsIt(): void
    {
        $before = TestDatabase::row("SELECT * FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]);

        $wrongPassword = $this->save(['verify' => 'falsch', 'title' => 'Nicht gespeichert']);
        $this->assertSame(422, $wrongPassword->status);
        $this->assertStringContainsString('Das angegebene Passwort ist falsch.', $wrongPassword->body);
        $this->assertStringContainsString('value="Nicht gespeichert"', $wrongPassword->body, 'input kept');

        $invalid = $this->save(['custom' => 'javascript:alert(1)', 'cname' => str_repeat('x', 13)]);
        $this->assertSame(422, $invalid->status);
        $this->assertStringContainsString('Die Loginseiten-URL ist ungültig', $invalid->body);
        $this->assertStringContainsString('Höchstens 12 Zeichen', $invalid->body);
        $this->assertStringContainsString('<details open>', $invalid->body, 'section with the error is open');

        $this->assertSame($before, TestDatabase::row("SELECT * FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]), 'nothing saved');
    }

    public function testWrongCurrentPasswordsLockTheAccount(): void
    {
        for ($i = 0; $i < Auth::MAX_FAILURES; $i++) {
            $this->save(['verify' => 'falsch', 'email' => 'neu@example.org']);
        }
        $response = $this->save(['verify' => TestDatabase::PASSWORD, 'email' => 'neu@example.org']);
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('Das angegebene Passwort ist falsch.', $response->body);
        $this->assertSame('tester@example.org', TestDatabase::value("SELECT u_mail FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]));

        $other = new Browser($this->server);
        $other->login();
        $this->assertNull($other->cookie('PHPSESSID'), 'login is locked too');
    }

    public function testMailAddressOfAnotherAccountIsRejected(): void
    {
        TestDatabase::pdo()->prepare("UPDATE userData SET u_mail = ? WHERE u_id = ?")->execute(['andere@example.org', TestDatabase::OTHER_USER_ID]);
        $response = $this->save(['email' => 'andere@example.org']);
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('Diese E-Mail-Adresse wird bereits verwendet.', $response->body);
    }

    public function testTwoAccountsTakingTheSameAddressAtTheSameTime(): void
    {
        $other = new Browser($this->server);
        $this->assertSame(302, $other->login(TestDatabase::OTHER_NICK, 'anderes123')->status);
        $form = ['email' => 'neu@example.org', 'custom' => '', 'title' => 'Geändert', 'cname' => '', 'style' => '0'];
        $responses = Browser::atOnce([
            [$this->browser, 'POST', 'ucp', $form + ['verify' => TestDatabase::PASSWORD, 'token' => $this->browser->csrfToken()], []],
            [$other, 'POST', 'ucp', ['email' => 'Neu@example.org'] + $form + ['verify' => 'anderes123', 'token' => $other->csrfToken()], []],
        ]);
        $statuses = array_map(fn (Response $r): int => $r->status, $responses);
        sort($statuses);
        $this->assertSame([303, 422], $statuses);
        foreach ($responses as $response) {
            $this->assertClean($response);
            if ($response->status === 422) {
                $this->assertStringContainsString(Accounts::TAKEN['mail'], $response->body);
            }
        }
        $this->assertSame(1, TestDatabase::value("SELECT COUNT(*) FROM userData WHERE u_mail = 'neu@example.org'"));
        $this->assertSame(1, TestDatabase::value("SELECT COUNT(*) FROM userData WHERE u_title = 'Geändert'"), 'the rejected form saved nothing');
    }

    public function testOwnAddressInOtherCaseIsNotTaken(): void
    {
        $this->assertSame(303, $this->save(['email' => 'Tester@Example.org'])->status);
    }

    public function testResetStatistics(): void
    {
        $this->assertSame(303, $this->save(['reset1' => '1', 'reset2' => '1', 'reset3' => '1'])->status);
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID]));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_user = 'Alice'"), 'nicknames removed');
    }

    public function testDeleteNeedsAllThreeBoxes(): void
    {
        $response = $this->save(['del1' => '1', 'del2' => '1']);
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('alle drei Boxen', $response->body);
        $this->assertNotNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]));
    }

    public function testDeleteAccount(): void
    {
        // Other invalid fields don't block the deletion
        $response = $this->save(['del1' => '1', 'del2' => '1', 'del3' => '1', 'cname' => str_repeat('x', 13)]);
        $this->assertSame(303, $response->status);
        $this->assertSame('/konto-geloescht', $response->header('Location'));
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID]));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_user = 'Alice' OR l_cid = 'testchat'"), 'logins anonymised');
        $this->assertNotNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = 0 AND l_server = 1"), 'kept for overall statistics');

        $this->assertStringContainsString('Konto gelöscht', $this->browser->get('konto-geloescht')->body);
        $this->assertSame(403, $this->browser->get('ucp')->status, 'logged out');
    }
}
