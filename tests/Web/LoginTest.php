<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

final class LoginTest extends WebTestCase
{
    public function testLoginAndLogout(): void
    {
        $response = $this->browser->login();
        $this->assertClean($response);
        $this->assertSame(302, $response->status);
        $this->assertSame('/', $response->header('Location'));
        $this->assertNotNull($this->browser->cookie('PHPSESSID'));

        $this->assertStringContainsString('Willkommen ' . TestDatabase::NICK, $this->browser->get('/')->body);

        $this->assertSame(302, $this->browser->get('logout')->status);
        $this->assertNull($this->browser->cookie('PHPSESSID'));
    }

    public function testSessionIdChangesOnLogin(): void
    {
        $this->browser->login();
        $first = $this->browser->cookie('PHPSESSID');
        $this->browser->login();
        $this->assertNotSame($first, $this->browser->cookie('PHPSESSID'));
    }

    public function testSameMessageForUnknownNickAndWrongPassword(): void
    {
        $unknown = $this->browser->login('gibtsnicht', 'irgendwas');
        $wrong = $this->browser->login(TestDatabase::NICK, 'falsch');
        $this->assertClean($unknown);
        $this->assertClean($wrong);
        $this->assertSame(422, $unknown->status);
        $this->assertSame(strip_tags($unknown->body), strip_tags($wrong->body));
        $this->assertStringContainsString('Nickname oder Passwort ist falsch', $unknown->body);
        $this->assertStringContainsString('Nickname oder Passwort ist falsch', $wrong->body);
    }

    public function testLockAfterFiveFailures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->browser->login(TestDatabase::OTHER_NICK, 'falsch');
        }
        $this->assertNotNull(TestDatabase::row("SELECT u_login_locked_until FROM userData WHERE u_id = ? AND u_login_locked_until > UNIX_TIMESTAMP()", [TestDatabase::OTHER_USER_ID]));
        // Even the right password doesn't help during the lock
        $response = $this->browser->login(TestDatabase::OTHER_NICK, 'anderes123');
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('Nickname oder Passwort ist falsch', $response->body);
        $this->assertStringNotContainsString('Willkommen', $this->browser->get('/')->body);
    }

    public function testBannedAccount(): void
    {
        TestDatabase::pdo()->prepare("UPDATE userData SET u_banned = 1 WHERE u_id = ?")->execute([TestDatabase::USER_ID]);
        try {
            $this->assertStringContainsString('Du bist gebannt!', $this->browser->login()->body);
            $this->assertStringNotContainsString('Willkommen', $this->browser->get('/')->body);
        } finally {
            TestDatabase::pdo()->prepare("UPDATE userData SET u_banned = 0 WHERE u_id = ?")->execute([TestDatabase::USER_ID]);
        }
    }

    public function testBannedWhileLoggedInIsLoggedOut(): void
    {
        $this->assertSame(302, $this->browser->login()->status);
        TestDatabase::pdo()->prepare("UPDATE userData SET u_banned = 1 WHERE u_id = ?")->execute([TestDatabase::USER_ID]);
        try {
            $this->assertStringNotContainsString('Willkommen', $this->browser->get('/')->body);
            TestDatabase::pdo()->prepare("UPDATE userData SET u_banned = 0 WHERE u_id = ?")->execute([TestDatabase::USER_ID]);
            $this->assertStringNotContainsString('Willkommen', $this->browser->get('/')->body, 'session ended, not just hidden');
        } finally {
            TestDatabase::pdo()->prepare("UPDATE userData SET u_banned = 0 WHERE u_id = ?")->execute([TestDatabase::USER_ID]);
        }
    }

    public function testLoginPageAndOldUrls(): void
    {
        $this->assertSame('/', $this->browser->get('login')->header('Location'), 'the login form is in the sidebar');
        $this->assertSame(404, $this->browser->get('_logout.php')->status);
    }
}
