<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\Browser;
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

        $page = $this->browser->get('/')->body;
        $this->assertStringContainsString('Willkommen ' . TestDatabase::NICK, $page);
        $this->assertStringContainsString('<form method="post" action="/logout"', $page, 'logout button in the sidebar');

        $this->assertSame(302, $this->browser->logout()->status);
        $this->assertNull($this->browser->cookie('PHPSESSID'));
        $this->assertStringNotContainsString('Willkommen', $this->browser->get('/')->body);
    }

    public function testSessionCookieIsSameSiteLax(): void
    {
        $cookies = $this->browser->login()->headers['set-cookie'] ?? [];
        $session = array_values(array_filter($cookies, fn (string $c): bool => str_starts_with($c, 'PHPSESSID=') && !str_contains($c, 'deleted')));
        $this->assertNotEmpty($session, 'session cookie set on login');
        foreach ($session as $cookie) {
            $this->assertMatchesRegularExpression('/;\s*SameSite=Lax/i', $cookie);
        }
    }

    public function testOldLogoutLinkDoesNotLogOut(): void
    {
        $this->browser->login();
        $response = $this->browser->get('logout');
        $this->assertSame(301, $response->status);
        $this->assertSame('/', $response->header('Location'));
        $this->assertStringContainsString('Willkommen ' . TestDatabase::NICK, $this->browser->get('/')->body, 'still logged in');
    }

    public function testLogoutWithoutSessionCookieSetsNoCookie(): void
    {
        // What a POST from another site looks like with a SameSite=Lax cookie: no cookie. Deleting it anyway would log the visitor out.
        $response = (new Browser($this->server))->logout();
        $this->assertSame(302, $response->status);
        $this->assertArrayNotHasKey('set-cookie', $response->headers);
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
