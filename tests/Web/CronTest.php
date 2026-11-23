<?php

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebServer;
use WkStats\Tests\Support\WebTestCase;

/**
 * Cron jobs (bin/console). cron:cleanup-chats asks the fake Webkicks of tests/Support/router.php: chats named
 * "gibtsnicht…" don't exist, "gesperrt…" are blocked, all others exist.
 */
final class CronTest extends WebTestCase
{
    public static function commands(): array
    {
        $commands = ['cron:chatderwoche', 'cron:password-resets', 'cron:cleanup-chats'];
        return array_combine($commands, array_map(fn ($c) => [$c], $commands));
    }

    #[DataProvider('commands')]
    public function testRunsCleanly(string $command): void
    {
        // cleanup-chats only as a dry run: a real run would write to log/ of the project
        $this->runCron($command, ...($command === 'cron:cleanup-chats' ? ['--dry-run'] : []));
    }

    public function testListsTheCronJobs(): void
    {
        $output = $this->runCron('list');
        foreach (array_keys(self::commands()) as $command) {
            $this->assertStringContainsString($command, $output);
        }
    }

    public function testChatOfTheWeekIsChosen(): void
    {
        $this->assertStringContainsString('Chat der Woche gewählt.', $this->runCron('cron:chatderwoche'));
        $this->assertNotNull(TestDatabase::row("SELECT c_u_id FROM cotd WHERE c_time > UNIX_TIMESTAMP() - 60"));
    }

    public function testNoChatOfTheWeekWithoutRecentLogins(): void
    {
        TestDatabase::reset();
        TestDatabase::pdo()->exec("DELETE FROM logins; DELETE FROM cotd");
        $this->runCron('cron:chatderwoche');
        $this->assertNull(TestDatabase::row("SELECT c_u_id FROM cotd"));
        TestDatabase::reset();
    }

    public function testCleanupDryRunListsGoneChatsAndDeletesNothing(): void
    {
        $insert = TestDatabase::pdo()->prepare("INSERT INTO userData (u_id, u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_desc, u_embed_key) VALUES (?, ?, ?, ?, '', '', 0, '', ?)");
        $insert->execute([901, 'weg', 3, 'gibtsnichtmehr', str_repeat('a', 32)]);
        $insert->execute([902, 'zu', 4, 'gesperrtchat', str_repeat('b', 32)]);
        $insert->execute([903, 'aktiv', 3, 'gibtsnichtaktiv', str_repeat('c', 32)]);
        TestDatabase::pdo()->exec("INSERT INTO logins (l_u_id, l_server, l_cid, l_user, l_gast, l_valid) VALUES (903, 3, 'gibtsnichtaktiv', 'Dora', 0, 1)");

        try {
            $output = $this->runCron('cron:cleanup-chats', '--dry-run');
            $this->assertMatchesRegularExpression('#\[dry-run\] würde löschen: \S+/gibtsnichtmehr \(404\) \(u_id 901\)#', $output);
            $this->assertMatchesRegularExpression('#\[dry-run\] würde löschen: \S+/gesperrtchat \(gesperrt\) \(u_id 902\)#', $output);
            $this->assertStringContainsString('übersprungen, 404, aber Logins in den letzten 30 Tagen', $output, 'recent logins protect a chat');
            $this->assertStringNotContainsString('testchat', $output, 'existing chats are not mentioned');
            $this->assertSame(5, (int)TestDatabase::row("SELECT COUNT(*) AS n FROM userData")['n'], 'nothing deleted');

            // --expect that doesn't match: aborted, exit code 1
            [$exit, $output] = $this->server->runCli('bin/console', ['cron:cleanup-chats', '--dry-run', '--expect=5']);
            $this->assertSame(1, $exit, $output);
            $this->assertStringContainsString('ABGEBROCHEN, nichts gelöscht: 2 Chats wären gelöscht worden, erwartet waren 5', $output);

            // Option values are checked by the console
            [$exit, $output] = $this->server->runCli('bin/console', ['cron:cleanup-chats', '--dry-run', '--expect=zwei']);
            $this->assertNotSame(0, $exit, $output);
        } finally {
            TestDatabase::reset();
        }
    }

    public function testOldScriptPathsStillRunTheJobs(): void
    {
        // Existing crontab lines ("php web/cron/<script>.php --option") keep working
        [$exit, $output] = $this->server->runCli('web/cron/cleanup_chats.php', ['--dry-run']);
        $this->assertSame(0, $exit, $output);

        // Over HTTP with the token: the command's output as text
        $response = $this->browser->get('cron/chatderwoche.php', ['X-Cron-Token' => WebServer::CRON_TOKEN]);
        $this->assertOk($response);
        $this->assertStringStartsWith('text/plain', (string)$response->header('Content-Type'));
        $this->assertStringContainsString('Chat der Woche gewählt.', $response->body);
    }
}
