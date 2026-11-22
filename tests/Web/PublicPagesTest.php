<?php

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Format;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** Every page renders without PHP errors for visitors who are not logged in. */
final class PublicPagesTest extends WebTestCase
{
    public static function pages(): array
    {
        $pages = ['/', 'impressum', 'datenschutz', 'nutzungsbedingungen', 'mediadaten',
            'topliste', 'anmelden', 'passwort',
            'konto-geloescht'];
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
        $csp = (string)$response->header('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self';", $csp);
        $this->assertStringContainsString("style-src 'self';", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertSame('nosniff', $response->header('X-Content-Type-Options'));
        $this->assertStringContainsString('<base href="' . $this->server->url . '"', $response->body);
    }

    public function testMembersOnlyPagesAskForLogin(): void
    {
        foreach (['codes', 'ucp', 'statistik', 'statistik/detail'] as $page) {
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
        // Counted from `logins`: 3 valid logins today (TestDatabase), days after today are empty
        $this->assertSame(3, $data['cur']['data'][(int)date('j') - 1]);
        if ((int)date('j') < 31) {
            $this->assertNull($data['cur']['data'][(int)date('j')]);
        }
    }

    public function testMediadatenTables(): void
    {
        // Test data (TestDatabase), valid logins: server 1: one chat, 5 logins (4 registered, 1 guest);
        // server 2: one chat, 1 registered; server 4: no chat, 1 anonymised guest login of a deleted chat
        $text = (string)preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '</td>'], [' ', ' | '], $this->browser->get('mediadaten')->body)));
        $this->assertStringContainsString('Derzeit nutzen 2 Chats wkstats.de', $text);
        $this->assertStringContainsString('Insgesamt: | Server 1 | Server 2 | Server 3 | Server 4 | 2 | 1 | 1 | 0 | 0 |', $text, 'chats per server');
        $this->assertStringContainsString('Insgesamt: | 7 | 5 | 1 | 0 | 1 |', $text, 'logins, including deleted chats');
        $this->assertStringContainsString('Registrierte: | 5 71.4% | 4 80% | 1 100% | 0 0% | 0 0% |', $text, 'share without division by zero');
        // Per chat: only logins of existing chats, (5 + 1) / 2
        $this->assertStringContainsString('Insgesamt: | 3 | 5 | 1 | 0 | 0 |', $text, 'logins per chat');
        $this->assertMatchesRegularExpression('/seit \d+ Jahren/', $text);
    }

    public function testMediadatenRegisteredEver(): void
    {
        // The highest account ID, rounded down to tens; deleted accounts (gaps) still count
        $pdo = TestDatabase::pdo();
        $pdo->exec("INSERT INTO userData (u_id, u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_desc, u_embed_key) VALUES (747, 'hoch', 3, 'hochchat', 'x', '', 0, '', 'k-hoch')");
        $pdo->exec("DELETE FROM userData WHERE u_id = 747");
        $pdo->exec("INSERT INTO userData (u_id, u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_desc, u_embed_key) VALUES (746, 'hoch2', 3, 'hochchat2', 'x', '', 0, '', 'k-hoch2')");
        try {
            $this->assertStringContainsString('Seit 2009 haben sich insgesamt über <strong>740</strong> Chats', $this->browser->get('mediadaten')->body);
        } finally {
            $pdo->exec("DELETE FROM userData WHERE u_id = 746");
        }
    }

    public function testMediadatenTotalsAreCountedFromTheIndex(): void
    {
        $plan = TestDatabase::row("EXPLAIN SELECT l_server, l_gast, COUNT(*), SUM(l_u_id <> 0) FROM logins WHERE l_valid = 1 GROUP BY l_server, l_gast");
        $this->assertSame('idx_logins_server', $plan['key']);
        $this->assertStringContainsString('Using index', (string)$plan['Extra']);
    }

    public function testNoInlineStylesInTemplates(): void
    {
        // The CSP blocks style attributes and <style> elements (style-src 'self')
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/templates', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/\sstyle=|<style/i', (string)file_get_contents((string)$file), (string)$file);
        }
    }
}
