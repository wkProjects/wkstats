<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/**
 * /statistik and /statistik/detail. Test chat: 5 logins (Alice 2, Bob 1, "<script>x</script>" 1, one guest),
 * 3 of them today; the other chat's login (Carol) must never show up.
 */
final class StatsPageTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(302, $this->browser->login()->status);
    }

    /** Page text: tags replaced by spaces, entities decoded, whitespace (including &nbsp;) collapsed */
    private function text(string $html): string
    {
        $text = html_entity_decode((string)preg_replace('/<[^>]*>/', ' ', $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string)preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    public function testOverview(): void
    {
        $response = $this->browser->get('statistik');
        $this->assertOk($response);
        $text = $this->text($response->body);
        $this->assertStringContainsString('Insgesamt: Logins: 5 Davon registriert: 4 Davon Gäste: 1', $text);
        $this->assertStringContainsString('Heute: Logins: 3 Davon registriert: 2 Davon Gäste: 1', $text);
        $this->assertStringContainsString('class="reg_graph share-80"', $response->body, 'bar: 80 % registered');
        $this->assertStringContainsString('class="guest_graph share-20"', $response->body);
        // Toplists, share of all logins in the column
        $this->assertStringContainsString('Insgesamt: 1. Alice 2 (40%) 2. <script>x</script> 1 (20%) 3. Bob 1 (20%)', $text);
        $this->assertStringContainsString('Heute: 1. Alice 1 (33.3%) 2. Bob 1 (33.3%)', $text);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $response->body, 'nicknames escaped');
        $this->assertStringNotContainsString('Carol', $text, 'other chat');
        $this->assertStringContainsString('<option value="10" selected>', $response->body);
    }

    public function testToplistSize(): void
    {
        $text = $this->text($this->browser->get('statistik?anzahl=5')->body);
        $this->assertStringContainsString('3. Bob', $text);

        // Only the offered sizes; anything else falls back to 10
        $this->assertStringContainsString('<option value="10" selected>', $this->browser->get('statistik?anzahl=-5')->body);
        $this->assertStringContainsString('<option value="50" selected>', $this->browser->get('statistik?anzahl=50')->body);
    }

    public function testDetailDefaultsToThisMonth(): void
    {
        $response = $this->browser->get('statistik/detail');
        $this->assertOk($response);
        $this->assertStringContainsString('value="' . date('Y-m-01') . 'T00:00"', $response->body);
        $this->assertStringContainsString('value="' . date('Y-m-d\TH:i') . '"', $response->body);
    }

    public function testDetailRange(): void
    {
        // The last four days: Alice (today and 3 days ago), Bob and the guest, not "<script>" (5 days ago)
        $from = date('Y-m-d\TH:i', time() - 4 * 86400);
        $to = date('Y-m-d\TH:i');
        $response = $this->browser->get('statistik/detail?' . http_build_query(['von' => $from, 'bis' => $to, 'anzahl' => '10']));
        $this->assertOk($response);
        $text = $this->text($response->body);
        $this->assertStringContainsString('Logins: 4 Davon registriert: 3 Davon Gäste: 1', $text);
        $this->assertStringContainsString('1. Alice 2 (50%) 2. Bob 1 (25%)', $text);
        $this->assertStringNotContainsString('<script>', $text);
        $this->assertStringContainsString('value="' . $from . '"', $response->body, 'form keeps the range');
    }

    public function testDetailWithoutLogins(): void
    {
        $response = $this->browser->get('statistik/detail?von=2010-01-01T00:00&bis=2010-12-31T23:59');
        $this->assertOk($response);
        $this->assertStringContainsString('Keine Logins gezählt', $response->body);
        $this->assertStringContainsString('Keine registrierten User eingeloggt.', $response->body);
    }

    public function testDetailRejectsInvalidRanges(): void
    {
        $reversed = $this->browser->get('statistik/detail?von=2026-02-01T00:00&bis=2026-01-01T00:00');
        $this->assertSame(422, $reversed->status);
        $this->assertStringContainsString('Die Startzeit liegt nach der Endzeit.', $reversed->body);

        foreach (['von=2026-02-31T00:00&bis=2026-03-01T00:00', 'von=gestern&bis=2026-03-01T00:00', 'von[]=1&bis=2026-03-01T00:00'] as $query) {
            $response = $this->browser->get("statistik/detail?$query");
            $this->assertClean($response, $query);
            $this->assertSame(422, $response->status, $query);
            $this->assertStringContainsString('vollständig', $response->body, $query);
        }
    }

    public function testOldUrlsRedirect(): void
    {
        $this->assertSame('/statistik', $this->browser->get('stats.php')->header('Location'));
        $this->assertSame('/statistik/detail', $this->browser->get('stats_special.php')->header('Location'));
    }

    public function testOtherChatSeesOnlyItsOwnLogins(): void
    {
        $this->browser->get('logout');
        $this->assertSame(302, $this->browser->login(TestDatabase::OTHER_NICK, 'anderes123')->status);
        $text = $this->text($this->browser->get('statistik')->body);
        $this->assertStringContainsString('Insgesamt: Logins: 1', $text);
        $this->assertStringContainsString('1. Carol 1 (100%)', $text);
        $this->assertStringNotContainsString('Alice', $text);
    }
}
