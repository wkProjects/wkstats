<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** Start page (/ and /news) through the front controller. */
final class StartPageTest extends WebTestCase
{
    public function testVisitorsSeeTheIntroduction(): void
    {
        $body = $this->browser->get('/')->body;
        $this->assertStringContainsString('WKstats.de - was ist das?', $body);
        $this->assertStringNotContainsString('Testnews', $body, 'news only for members');
        $this->assertStringNotContainsString('Chat der Woche', $body);
    }

    public function testAddresses(): void
    {
        $this->assertOk($this->browser->get('news'));
        $this->assertOk($this->browser->get('news/'));
    }

    public function testNewsForMembers(): void
    {
        $this->browser->login();
        $body = $this->browser->get('/')->body;
        $this->assertStringContainsString('<h3>Testnews</h3>', $body);
        $this->assertStringContainsString('Erste Zeile 🙂', $body, 'smiley');
        $this->assertStringContainsString('<a href="https://example.org" title="Link">Link</a>', $body);
        $this->assertMatchesRegularExpression('#\d{1,2}\. (Januar|Februar|März|April|Mai|Juni|Juli|August|September|Oktober|November|Dezember) \d{4} um \d\d:\d\d Uhr von <span class="nick">' . TestDatabase::NICK . '</span>#', $body);
    }

    public function testNewNewsNoticeUntilNextLogin(): void
    {
        TestDatabase::pdo()->prepare("UPDATE userData SET u_lastnews = 0 WHERE u_id = ?")->execute([TestDatabase::USER_ID]);
        $this->browser->login();
        $this->assertStringContainsString('Neue News', $this->browser->get('/')->body);
        $newest = (int)TestDatabase::value("SELECT MAX(n_id) AS id FROM news");
        $this->assertSame($newest, (int)TestDatabase::value("SELECT u_lastnews FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]), 'marked as read');
        // Still shown during this session, gone after logging in again
        $this->assertStringContainsString('Neue News', $this->browser->get('/')->body);
        $this->browser->logout();
        $this->browser->login();
        $this->assertStringNotContainsString('Neue News', $this->browser->get('/')->body);
    }

    public function testChatOfTheWeek(): void
    {
        $this->browser->login();
        $body = $this->browser->get('/')->body;
        $this->assertStringContainsString('<a href="https://example.org/login?a=1&amp;b=2" target="_blank">server1/testchat</a>', $body, 'own login page, escaped once');
        $this->assertStringContainsString('target="_blank">Test &amp; Co</a>', $body, 'title escaped');
        $this->assertMatchesRegularExpression('#Logins bisher:</td><td>5</td>#', $body);
    }

    public function testWithoutNews(): void
    {
        TestDatabase::pdo()->exec("DELETE FROM news");
        try {
            $this->browser->login();
            $response = $this->browser->get('/');
            $this->assertOk($response);
            $this->assertStringContainsString('Keine News vorhanden!', $response->body);
            $this->assertStringNotContainsString('Neue News', $response->body);
        } finally {
            TestDatabase::reset();
        }
    }
}
