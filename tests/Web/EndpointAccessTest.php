<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\WebServer;
use WkStats\Tests\Support\WebTestCase;

/** Endpoints that must refuse requests: removed scripts, cron without token. */
final class EndpointAccessTest extends WebTestCase
{
    public function testLoginLookupIsGone(): void
    {
        // It showed any chat user's nickname, chat and login time to anyone (removed for data protection)
        $this->assertSame(404, $this->browser->get('showlogin.php')->status);
        $this->assertSame(404, $this->browser->post('scripts/showlogin.php', ['lid' => '1'])->status);
    }

    public function testCronNeedsToken(): void
    {
        $this->assertSame(403, $this->browser->get('cron/password_resets.php')->status);
        $this->assertSame(403, $this->browser->get('cron/password_resets.php', ['X-Cron-Token' => 'wrong'])->status);
        $this->assertOk($this->browser->get('cron/password_resets.php', ['X-Cron-Token' => WebServer::CRON_TOKEN]));
    }
}
