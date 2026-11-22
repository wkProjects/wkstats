<?php

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Format;
use WkStats\Tests\Support\WebTestCase;

/** Every page renders without PHP errors for visitors who are not logged in. */
final class PublicPagesTest extends WebTestCase
{
    public static function pages(): array
    {
        $pages = ['/', 'impressum', 'datenschutz', 'nutzungsbedingungen', 'mediadaten.php',
            'toplist.php', 'anmelden.php', 'passwort.php', 'banned.php', 'error.php',
            'activate.php', 'stats.php', 'stats_special.php', 'codes.php', 'ucp.php'];
        return array_combine($pages, array_map(fn ($p) => [$p], $pages));
    }

    #[DataProvider('pages')]
    public function testPageRenders(string $page): void
    {
        $response = $this->browser->get($page);
        $this->assertOk($response, $page);
        $this->assertStringContainsString('</html>', $response->body, "$page is complete");
    }

    public function testSecurityHeaders(): void
    {
        $response = $this->browser->get('impressum');
        $this->assertStringContainsString("script-src 'self';", (string)$response->header('Content-Security-Policy'));
        $this->assertSame('nosniff', $response->header('X-Content-Type-Options'));
        $this->assertStringContainsString('<base href="' . $this->server->url . '"', $response->body);
    }

    public function testMembersOnlyPagesAskForLogin(): void
    {
        foreach (['stats.php', 'stats_special.php', 'codes.php', 'ucp.php'] as $page) {
            $this->assertStringContainsString('Du bist nicht eingeloggt!', $this->browser->get($page)->body, $page);
        }
    }

    public function testToplist(): void
    {
        $this->assertOk($toplist = $this->browser->get('toplist.php'));
        // Profile values from the database are escaped
        $this->assertStringContainsString('Test &amp; Co', $toplist->body);
        $this->assertStringContainsString('https://example.org/login?a=1&amp;b=2', $toplist->body);
    }

    public function testMediadatenChartData(): void
    {
        $body = $this->browser->get('mediadaten.php')->body;
        $this->assertMatchesRegularExpression('#<script type="application/json" id="loginChartData">(.+?)</script>#', $body);
        preg_match('#id="loginChartData">(.+?)</script>#', $body, $m);
        $data = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(Format::monthName(new \DateTimeImmutable()), $data['cur']['label'], 'German month name');
        $this->assertCount(31, $data['cur']['data']);
        $this->assertSame(10, $data['cur']['data'][(int)date('j') - 1]);
    }
}
