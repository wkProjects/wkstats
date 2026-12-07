<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\WebTestCase;

/** Pages served by web/index.php (routes and Twig layout). */
final class FrontControllerTest extends WebTestCase
{
    public function testImpressumForVisitors(): void
    {
        $response = $this->browser->get('impressum');
        $this->assertOk($response);
        $this->assertStringContainsStringIgnoringCase('text/html; charset=UTF-8', (string)$response->header('Content-Type'));
        $this->assertStringContainsString('<h3>Impressum</h3>', $response->body);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $response->body);
        $this->assertStringNotContainsString('<base', $response->body, 'links are root-relative');
        $this->assertStringContainsString('action="/login"', $response->body, 'login box');
        $this->assertStringContainsString('href="/anmelden"', $response->body, 'visitor navigation');
        $this->assertStringContainsString('<html lang="de" data-theme="blue">', $response->body, 'default design');
        $this->assertMatchesRegularExpression('#<link href="/style/site\.css\?v=[0-9a-f]{8}" rel="stylesheet">#', $response->body, 'versioned stylesheet');
        $this->assertOk($this->browser->get('impressum/'));
    }

    public function testFrontControllerIsTheOnlyPhpFileInWebRoot(): void
    {
        $root = dirname(__DIR__, 2) . '/web';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        $phpFiles = [];
        foreach ($files as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $phpFiles[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }
        $this->assertSame(['index.php'], $phpFiles);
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

    public function testFilesAreServedDirectly(): void
    {
        $this->assertSame(200, $this->browser->get('robots.txt')->status);
        $this->assertSame(404, $this->browser->get('_login.php')->status, 'old scripts are gone');
    }

    public function testLoggedInLayout(): void
    {
        $this->assertSame(302, $this->browser->login()->status);
        $page = $this->browser->get('impressum');
        $this->assertOk($page);
        $this->assertStringContainsString('href="/codes"', $page->body, 'member navigation');
        $this->assertStringNotContainsString('Herzlich willkommen', $page->body, 'chat has logins');
        // 5 logins: 4 registered, 1 guest
        $this->assertStringContainsString('LoginsindiesemChat:5Davonregistriert:4(80%)DavonGäste:1(20%)', $this->sidebarText($page->body));
    }

    private function sidebarText(string $html): string
    {
        $this->assertSame(1, preg_match('#<aside id="sidebar">(.*?)</aside>#s', $html, $m), 'sidebar found');
        return (string)preg_replace('/\s+/u', '', html_entity_decode(strip_tags($m[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
