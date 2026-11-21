<?php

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

    public static function pages(): array
    {
        $pages = ['index.php', 'stats.php', 'stats_special.php', 'codes.php', 'ucp.php', 'mediadaten.php', 'toplist.php', 'anmelden.php'];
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
        $body = $this->browser->get('index.php')->body;
        $this->assertStringContainsString('Testnews', $body);
        $this->assertStringContainsString('happy.png', $body);
        $this->assertStringContainsString('<a href="https://example.org" title="Link">Link</a>', $body);
    }

    public function testChatOfTheWeek(): void
    {
        // The test chat doesn't exist at Webkicks, so the online count is unknown and its row is left out
        $body = $this->browser->get('index.php')->body;
        $this->assertStringContainsString('Chat der Woche', $body);
        $this->assertStringContainsString('<strong>' . TestDatabase::NICK . '</strong>', $body);
        $this->assertStringNotContainsString('Momentan online', $body);
    }

    public function testEmbedCodesUseTheStoredKey(): void
    {
        $key = TestDatabase::row("SELECT u_embed_key FROM userData WHERE u_id = ?", [TestDatabase::USER_ID])['u_embed_key'];
        $body = $this->browser->get('codes.php')->body;
        $this->assertStringContainsString("textausgabe/$key/all", $body);
        $this->assertStringContainsString("graphic/{$key}_aqua.png", $body);
    }

    public function testProfileValuesAreEscaped(): void
    {
        $body = $this->browser->get('ucp.php')->body;
        $this->assertStringContainsString('value="Test &amp; Co"', $body);
        $this->assertStringContainsString('Beschreibung &lt;b&gt;fett&lt;/b&gt;', $body);
    }

    public function testStatsEndpoint(): void
    {
        $response = $this->browser->post('scripts/stats/gesamt/getstats.php', ['id' => (string)TestDatabase::OTHER_USER_ID]);
        $this->assertOk($response);
        $xml = simplexml_load_string($response->body);
        // Own chat (5 logins), not the one asked for via "id"
        $this->assertSame('5', (string)$xml->logins[0]->lg[0]);
    }

    public function testToplistEndpointEscapesNicknames(): void
    {
        $response = $this->browser->post('scripts/stats/gesamt/gettoplist.php', ['tlnum' => '50']);
        $this->assertOk($response);
        $this->assertNotFalse(simplexml_load_string($response->body), 'valid XML');
        $this->assertStringContainsString('&lt;script&gt;', $response->body);
    }

    public function testToplistSizeIsClamped(): void
    {
        $response = $this->browser->post('scripts/stats/gesamt/gettoplist.php', ['tlnum' => '-5']);
        $this->assertOk($response);
        $xml = simplexml_load_string($response->body);
        $this->assertCount(1, $xml->toplist[0]->user);
    }

    public function testDetailStatsEndpoint(): void
    {
        $now = time();
        $fields = ['f_d' => '1', 'f_m' => '1', 'f_y' => '2009', 'f_h' => '0', 'f_mi' => '0', 'f_s' => '0',
            't_d' => date('j', $now), 't_m' => date('n', $now), 't_y' => date('Y', $now), 't_h' => '23', 't_mi' => '59', 't_s' => '59', 'tlnum' => '10'];
        $response = $this->browser->post('scripts/stats/detail/stats_special.php', $fields);
        $this->assertOk($response);
        $this->assertStringContainsString('Topliste', $response->body);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $response->body);
    }

    public function testLoginLookup(): void
    {
        $id = TestDatabase::row("SELECT MIN(l_id) AS id FROM logins")['id'];
        $response = $this->browser->post('scripts/showlogin.php', ['lid' => (string)$id]);
        $this->assertOk($response);
        $this->assertStringContainsString('testchat', $response->body);
    }
}
