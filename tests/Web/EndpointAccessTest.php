<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\WebTestCase;

/** Endpoints that must refuse requests: removed scripts. */
final class EndpointAccessTest extends WebTestCase
{
    public function testLoginLookupIsGone(): void
    {
        // It showed any chat user's nickname, chat and login time to anyone (removed for data protection)
        $this->assertSame(404, $this->browser->get('showlogin.php')->status);
        $this->assertSame(404, $this->browser->post('scripts/showlogin.php', ['lid' => '1'])->status);
    }

    public function testCronScriptsAreGone(): void
    {
        // The jobs run as bin/console commands only (scheduled tasks), never over HTTP
        foreach (['chatderwoche', 'cleanup_chats', 'password_resets'] as $script) {
            $response = $this->browser->get("cron/$script.php", ['X-Cron-Token' => 'anything']);
            $this->assertClean($response, $script);
            $this->assertSame(404, $response->status, $script);
        }
    }
}
