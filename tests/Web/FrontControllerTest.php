<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\WebTestCase;

/** Pages served by web/app.php (routes, Twig layout) next to the old pages. */
final class FrontControllerTest extends WebTestCase
{
    public function testImpressumForVisitors(): void
    {
        $response = $this->browser->get('impressum');
        $this->assertOk($response);
        $this->assertStringContainsString('text/html; charset=UTF-8', (string)$response->header('Content-Type'));
        $this->assertStringContainsString('<h3>Impressum</h3>', $response->body);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $response->body);
        $this->assertStringContainsString('<base href="' . $this->server->url . '">', $response->body);
        $this->assertStringContainsString('action="login"', $response->body, 'login box');
        $this->assertStringContainsString('href="/anmelden"', $response->body, 'visitor navigation');
        $this->assertStringContainsString('/style/style.php?anzahl=3', $response->body);
        $this->assertOk($this->browser->get('impressum/'));
    }

    public function testOldUrlsRedirect(): void
    {
        foreach (['impressum', 'datenschutz', 'nutzungsbedingungen', 'mediadaten', 'codes', 'ucp'] as $page) {
            $response = $this->browser->get("$page.php");
            $this->assertSame(301, $response->status, $page);
            $this->assertSame("/$page", $response->header('Location'), $page);
        }
    }

    public function testLegalPages(): void
    {
        $this->assertStringContainsString('<h3>Datenschutz</h3>', $this->browser->get('datenschutz')->body);
        $this->assertStringContainsString('<ol class="terms">', $this->browser->get('nutzungsbedingungen')->body);
    }

    public function testUnknownUrlIs404Page(): void
    {
        $response = $this->browser->get('gibt-es-nicht');
        $this->assertClean($response);
        $this->assertSame(404, $response->status);
        $this->assertStringContainsString('Seite nicht gefunden', $response->body);
        $this->assertStringContainsString('</html>', $response->body);
    }

    public function testWrongMethodIs405(): void
    {
        $this->assertSame(405, $this->browser->post('impressum', [])->status);
    }

    public function testFilesAndOldPagesAreNotRouted(): void
    {
        $this->assertSame(200, $this->browser->get('robots.txt')->status);
        $this->assertOk($this->browser->get('anmelden.php'));
    }

    public function testLoggedInLayoutMatchesOldSidebar(): void
    {
        $this->assertSame(302, $this->browser->login()->status);
        $new = $this->browser->get('impressum');
        $this->assertOk($new);
        $this->assertStringContainsString('href="/codes"', $new->body, 'member navigation');
        $this->assertStringContainsString('/style/style.php?anzahl=5', $new->body);
        $this->assertStringNotContainsString('Herzlich willkommen', $new->body, 'chat has logins');

        // Same numbers as the old _sidebar.inc.php (5 logins: 4 registered, 1 guest)
        $old = $this->browser->get('anmelden.php');
        $this->assertSame($this->sidebarText($old->body), $this->sidebarText($new->body));
        $this->assertStringContainsString('LoginsindiesemChat:5Davonregistriert:4(80%)DavonGäste:1(20%)', $this->sidebarText($new->body));
    }

    private function sidebarText(string $html): string
    {
        $this->assertSame(1, preg_match('#<(?:div|aside) id="sidebar">(.*?)<div class="sidebar_footer">#s', $html, $m), 'sidebar found');
        // Whitespace removed: the old markup has none between table cells, the template does
        return (string)preg_replace('/\s+/u', '', html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
