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
        $pages = ['/', 'impressum', 'datenschutz', 'nutzungsbedingungen', 'mediadaten',
            'topliste', 'anmelden.php', 'passwort', 'banned.php', 'error.php',
            'activate.php', 'stats.php', 'stats_special.php', 'konto-geloescht'];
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
        foreach (['stats.php', 'stats_special.php'] as $page) {
            $this->assertStringContainsString('Du bist nicht eingeloggt!', $this->browser->get($page)->body, $page);
        }
        // Pages of the front controller (members-only routes) answer 403
        foreach (['codes', 'ucp'] as $page) {
            $response = $this->browser->get($page);
            $this->assertClean($response, $page);
            $this->assertSame(403, $response->status, $page);
            $this->assertStringContainsString('Du bist nicht eingeloggt!', $response->body, $page);
            $this->assertStringContainsString('action="login"', $response->body, "$page: login box");
        }
    }

    public function testToplist(): void
    {
        $this->assertOk($toplist = $this->browser->get('topliste'));
        // Profile values from the database are escaped
        $this->assertStringContainsString('Test &amp; Co', $toplist->body);
        $this->assertStringContainsString('https://example.org/login?a=1&amp;b=2', $toplist->body);
        // Most active first: the test chat has 5 logins in the last 90 days, the other chat 1
        $text = (string)preg_replace('/\s+/', ' ', strip_tags($toplist->body));
        $this->assertMatchesRegularExpression('#1\. Testchat Test & Co 0\.06 \(5\) 2\. server2 / anderer server2 / anderer 0\.01 \(1\)#', html_entity_decode($text));

        $old = $this->browser->get('toplist.php');
        $this->assertSame(301, $old->status);
        $this->assertSame('/topliste', $old->header('Location'));
    }

    public function testMediadatenChartData(): void
    {
        $body = $this->browser->get('mediadaten')->body;
        $this->assertSame(1, preg_match('#<canvas id="loginChart"[^>]* data-chart="([^"]+)"#', $body, $m), 'chart data attribute');
        $data = json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(Format::monthName(new \DateTimeImmutable()), $data['cur']['label'], 'German month name');
        $this->assertCount(31, $data['cur']['data']);
        $this->assertSame(10, $data['cur']['data'][(int)date('j') - 1]);
    }

    public function testMediadatenTables(): void
    {
        // Test data (TestDatabase): server 1: 120 chats, 1200 logins (960 registered); server 2: 80 / 800 (640);
        // server 3: no chats; server 4: 15 / 150 (120); other servers don't exist in the table
        $text = (string)preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '</td>'], [' ', ' | '], $this->browser->get('mediadaten')->body)));
        $this->assertStringContainsString('Insgesamt haben wir Logins in 215 Chats gezählt', $text);
        $this->assertStringContainsString('Insgesamt: | Server 1 | Server 2 | Server 3 | Server 4 | 215 | 120 | 80 | 0 | 15 |', $text, 'chats per server');
        $this->assertStringContainsString('Insgesamt: | 2150 | 1200 | 800 | 0 | 150 |', $text, 'logins');
        $this->assertStringContainsString('Registrierte: | 1720 80% | 960 80% | 640 80% | 0 0% | 120 80% |', $text, 'share without division by zero');
        $this->assertStringContainsString('Insgesamt: | 10 | 10 | 10 | 0 | 10 |', $text, 'logins per chat');
        $this->assertMatchesRegularExpression('/seit \d+ Jahren/', $text);
    }
}
