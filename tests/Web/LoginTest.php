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
        $this->assertSame($this->server->url, $response->header('Location'));
        $this->assertNotNull($this->browser->cookie('PHPSESSID'));

        $this->assertStringContainsString('Willkommen ' . TestDatabase::NICK, $this->browser->get('index.php')->body);

        $this->assertSame(302, $this->browser->get('_logout.php')->status);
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
        $this->assertSame(200, $response->status);
        $this->assertStringContainsString('Nickname oder Passwort ist falsch', $response->body);
        $this->assertStringNotContainsString('Willkommen', $this->browser->get('index.php')->body);
    }
}
