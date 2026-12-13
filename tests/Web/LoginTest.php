<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkProjects\WebCore\Session;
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

    public function testOnlySuccessfulLoginsUpdateLastLogin(): void
    {
        $params = [TestDatabase::USER_ID];
        $select = 'SELECT u_last_login FROM userData WHERE u_id = ?';
        TestDatabase::run('UPDATE userData SET u_last_login = NULL WHERE u_id = ?', $params);

        $this->assertSame(422, $this->browser->login(TestDatabase::NICK, 'falsch')->status);
        $this->assertNull(TestDatabase::value($select, $params));

        $this->assertSame(302, $this->browser->login()->status);
        $this->assertNotNull(TestDatabase::value($select, $params));

        $previous = '2020-01-01 00:00:00';
        TestDatabase::run('UPDATE userData SET u_last_login = ? WHERE u_id = ?', [$previous, TestDatabase::USER_ID]);
        $this->browser->get('/');
        $this->assertSame($previous, TestDatabase::value($select, $params));
        $this->browser->logout();
        $this->assertSame(302, $this->browser->login()->status);
        $this->assertGreaterThan($previous, TestDatabase::value($select, $params));
    }

    public function testSessionIsStoredInTheDatabase(): void
    {
        // So logins survive a deployment (a new container) instead of living in its /tmp
        $this->browser->login();
        $id = (string) $this->browser->cookie('PHPSESSID');
        $row = TestDatabase::row('SELECT sess_lifetime - UNIX_TIMESTAMP() AS remaining FROM sessions WHERE sess_id = ?', [$id]);
        $this->assertNotNull($row, 'session row after login');
        $this->assertEqualsWithDelta(Session::LIFETIME, $row['remaining'], 5);

        $this->browser->logout();
        $this->assertNull(TestDatabase::row('SELECT 1 FROM sessions WHERE sess_id = ?', [$id]), 'deleted on logout');
    }

    public function testExpiredSessionIsLoggedOut(): void
    {
        $this->browser->login();
        TestDatabase::run('UPDATE sessions SET sess_lifetime = UNIX_TIMESTAMP() - 1 WHERE sess_id = ?', [$this->browser->cookie('PHPSESSID')]);
        $this->assertStringNotContainsString('Willkommen', $this->browser->get('/')->body);
    }

    public function testVisitorsGetNoCookie(): void
    {
        foreach (['/', 'impressum', 'topliste', 'anmelden', 'passwort', 'codes'] as $path) {
            $this->assertArrayNotHasKey('set-cookie', $this->browser->get($path)->headers, $path);
        }
    }

    public function testPagesOfTheSessionAreNotCached(): void
    {
        $this->browser->login();
        $this->assertSame('no-store, private', $this->browser->get('/')->header('Cache-Control'));
        $this->assertSame('no-cache, private', (new Browser($this->server))->get('/')->header('Cache-Control'), 'visitors');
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

    public function testFailuresAtTheSameTimeAllCount(): void
    {
        TestDatabase::run("UPDATE userData SET u_login_failures = 0, u_login_locked_until = NULL WHERE u_id = ?", [TestDatabase::OTHER_USER_ID]);
        $attempt = fn (): array => [new Browser($this->server), 'POST', 'login', ['nickname' => TestDatabase::OTHER_NICK, 'password' => 'falsch'], []];
        foreach (Browser::atOnce([$attempt(), $attempt(), $attempt()]) as $response) {
            $this->assertSame(422, $response->status);
        }
        $this->assertSame(3, TestDatabase::value("SELECT u_login_failures FROM userData WHERE u_id = ?", [TestDatabase::OTHER_USER_ID]));

        // Seven more at once: two are checked (the second locks the account), the others not at all
        $responses = Browser::atOnce(array_map(fn (): array => $attempt(), range(1, 7)));
        $this->assertSame(array_fill(0, 7, 422), array_map(fn ($r): int => $r->status, $responses));
        $this->assertSame(
            ['u_login_failures' => 5, 'locked' => 1],
            TestDatabase::row("SELECT u_login_failures, u_login_locked_until > UNIX_TIMESTAMP() AS locked FROM userData WHERE u_id = ?", [TestDatabase::OTHER_USER_ID]),
        );

        // Once the lock is over, counting starts again, and the right password clears it
        TestDatabase::run("UPDATE userData SET u_login_locked_until = UNIX_TIMESTAMP() - 1 WHERE u_id = ?", [TestDatabase::OTHER_USER_ID]);
        $this->browser->login(TestDatabase::OTHER_NICK, 'falsch');
        $this->assertSame(
            ['u_login_failures' => 1, 'u_login_locked_until' => null],
            TestDatabase::row("SELECT u_login_failures, u_login_locked_until FROM userData WHERE u_id = ?", [TestDatabase::OTHER_USER_ID]),
        );
        $this->assertSame(302, $this->browser->login(TestDatabase::OTHER_NICK, 'anderes123')->status);
        $this->assertSame(0, TestDatabase::value("SELECT u_login_failures FROM userData WHERE u_id = ?", [TestDatabase::OTHER_USER_ID]));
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
