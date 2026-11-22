<?php

namespace WkStats\Tests\Web;

use WkStats\Tests\Support\WebServer;
use WkStats\Tests\Support\WebTestCase;

/** Statistics endpoints refuse visitors who are not logged in; endpoint scripts only answer POST. */
final class EndpointAccessTest extends WebTestCase
{
    public function testStatsEndpointsNeedLogin(): void
    {
        foreach (['scripts/stats/gesamt/getstats.php', 'scripts/stats/gesamt/gettoplist.php', 'scripts/stats/detail/stats_special.php'] as $endpoint) {
            $response = $this->browser->post($endpoint, ['id' => '1']);
            $this->assertClean($response, $endpoint);
            $this->assertSame(403, $response->status, $endpoint);
        }
    }

    public function testEndpointScriptsOnlyAnswerPost(): void
    {
        $this->assertSame(405, $this->browser->get('scripts/stats/detail/stats_special.php')->status);
    }

    public function testLoginLookupIsGone(): void
    {
        // It showed any chat user's nickname, chat and login time to anyone (removed for data protection)
        $this->assertSame(404, $this->browser->get('showlogin.php')->status);
        $this->assertSame(404, $this->browser->post('scripts/showlogin.php', ['lid' => '1'])->status);
    }

    public function testCronNeedsToken(): void
    {
        $this->assertSame(403, $this->browser->get('cron/test.php')->status);
        $this->assertSame(403, $this->browser->get('cron/test.php', ['X-Cron-Token' => 'wrong'])->status);
        $this->assertOk($this->browser->get('cron/test.php', ['X-Cron-Token' => WebServer::CRON_TOKEN]));
    }
}
