<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** Saving the profile page (ucp.php). */
final class ProfileTest extends WebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->browser->login();
    }

    /** @param array<string, string> $changes */
    private function save(array $changes): \WkStats\Tests\Support\Response
    {
        $form = ['verify' => TestDatabase::PASSWORD, 'email' => 'tester@example.org', 'custom' => '', 'title' => '', 'cname' => '', 'desc' => '', 'style' => '0'];
        return $this->browser->post('ucp.php', array_merge($form, $changes));
    }

    public function testSave(): void
    {
        $response = $this->save(['title' => 'Neuer <b>Titel</b>', 'custom' => 'https://example.org/chat', 'style' => '2', 'invisible' => '1']);
        $this->assertClean($response);
        $this->assertSame($this->server->url . 'ucp/success', $response->header('Location'));
        $row = TestDatabase::row("SELECT u_title, u_page, u_style, u_invisible FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]);
        $this->assertSame(['u_title' => 'Neuer Titel', 'u_page' => 'https://example.org/chat', 'u_style' => 2, 'u_invisible' => 1], $row);
    }

    public function testRemovingTheMailAddressWorks(): void
    {
        $this->assertSame($this->server->url . 'ucp/success', $this->save(['email' => ''])->header('Location'));
    }

    public function testRejectsInvalidInput(): void
    {
        $this->assertSame($this->server->url . 'ucp/invpass', $this->save(['verify' => 'falsch'])->header('Location'));
        $this->assertSame($this->server->url . 'ucp/invlogin', $this->save(['custom' => 'javascript:alert(1)'])->header('Location'));
        $this->assertSame($this->server->url . 'ucp/toolong', $this->save(['cname' => str_repeat('x', 13)])->header('Location'));
        $this->assertSame($this->server->url . 'ucp/shortpass', $this->save(['newpass1' => 'kurz', 'newpass2' => 'kurz'])->header('Location'));
        $this->assertSame($this->server->url . 'ucp/diffpass', $this->save(['newpass1' => 'langgenug1', 'newpass2' => 'langgenug2'])->header('Location'));
    }

    public function testResetStatistics(): void
    {
        $response = $this->save(['reset1' => '1', 'reset2' => '1', 'reset3' => '1']);
        $this->assertClean($response);
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID]));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_user = 'Alice'"), 'nicknames removed');
    }

    public function testDeleteAccount(): void
    {
        $response = $this->save(['del1' => '1', 'del2' => '1', 'del3' => '1']);
        $this->assertClean($response);
        $this->assertStringContainsString('Löschung erfolgreich', $response->body);
        $this->assertNull(TestDatabase::row("SELECT u_id FROM userData WHERE u_id = ?", [TestDatabase::USER_ID]));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = ?", [TestDatabase::USER_ID]));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_user = 'Alice' OR l_cid = 'testchat'"), 'logins anonymised');
        $this->assertNotNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_u_id = 0 AND l_server = 1"), 'kept for overall statistics');
    }
}
