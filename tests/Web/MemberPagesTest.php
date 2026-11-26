<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** Pages and endpoints for logged-in users. */
final class MemberPagesTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(302, $this->browser->login()->status);
    }

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        $pages = ['/', 'statistik', 'statistik/detail', 'codes', 'ucp', 'mediadaten', 'topliste', 'anmelden'];
        return array_combine($pages, array_map(fn ($p) => [$p], $pages));
    }

    #[DataProvider('pages')]
    public function testPageRenders(string $page): void
    {
        $response = $this->browser->get($page);
        $this->assertOk($response, $page);
        $this->assertStringContainsString('</html>', $response->body, "$page is complete");
    }

    public function testNewsAreShown(): void
    {
        $body = $this->browser->get('/')->body;
        $this->assertStringContainsString('Testnews', $body);
        $this->assertStringContainsString('Erste Zeile 🙂', $body, 'smiley as emoji');
        $this->assertStringContainsString('<a href="https://example.org" title="Link">Link</a>', $body);
    }

    public function testChatOfTheWeek(): void
    {
        // The test chat doesn't exist at Webkicks, so the online count is unknown and its row is left out
        $body = $this->browser->get('/')->body;
        $this->assertStringContainsString('Chat der Woche', $body);
        $this->assertStringContainsString('server1/testchat', $body);
        $this->assertStringNotContainsString('Besitzer', $body, 'owner nickname not shown');
        $this->assertStringNotContainsString('Momentan online', $body);
    }

    public function testEmbedCodesUseTheStoredKey(): void
    {
        $key = TestDatabase::value("SELECT u_embed_key FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]);
        $body = $this->browser->get('codes')->body;
        $this->assertStringContainsString($this->server->url . "textausgabe/$key/all", $body, 'absolute: the code goes into the chat');
        $this->assertStringContainsString("graphic/{$key}_aqua.png", $body);
        $this->assertStringContainsString('__count.php', $body, 'counting script');
        $this->assertStringContainsString('<option value="dunkelgruen">Dunkelgrün</option>', $body);
    }

    public function testProfileValuesAreEscaped(): void
    {
        $body = $this->browser->get('ucp')->body;
        $this->assertStringContainsString('value="Test &amp; Co"', $body);
        $this->assertStringContainsString('Beschreibung &lt;b&gt;fett&lt;/b&gt;', $body);
    }
}
