<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/**
 * Cron jobs (bin/console). cron:cleanup-chats asks the fake Webkicks of tests/Support/router.php: chats named
 * "gibtsnicht…" don't exist, "gesperrt…" are blocked, all others exist.
 */
final class CronTest extends WebTestCase
{
    /** @return array<string, array{string}> */
    public static function commands(): array
    {
        $commands = ['cron:chatderwoche', 'cron:password-resets', 'cron:cleanup-chats'];
        return array_combine($commands, array_map(fn ($c) => [$c], $commands));
    }

    #[DataProvider('commands')]
    public function testRunsCleanly(string $command): void
    {
        // cleanup-chats only as a dry run: a real run would write to log/ of the project
        $this->runConsole($command, ...($command === 'cron:cleanup-chats' ? ['--dry-run'] : []));
    }

    public function testListsTheCronJobs(): void
    {
        $output = $this->runConsole('list');
        foreach (array_keys(self::commands()) as $command) {
            $this->assertStringContainsString($command, $output);
        }
    }

    public function testChatOfTheWeekIsChosen(): void
    {
        $this->assertStringContainsString('Chat der Woche gewählt.', $this->runConsole('cron:chatderwoche'));
        $this->assertNotNull(TestDatabase::row("SELECT c_u_id FROM cotd WHERE c_time > UNIX_TIMESTAMP() - 60"));
    }

    public function testNoChatOfTheWeekWithoutRecentLogins(): void
    {
        TestDatabase::reset();
        TestDatabase::pdo()->exec("DELETE FROM logins; DELETE FROM cotd");
        $this->runConsole('cron:chatderwoche');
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
            $output = $this->runConsole('cron:cleanup-chats', '--dry-run');
            $this->assertMatchesRegularExpression('#\[dry-run\] würde löschen: \S+/gibtsnichtmehr \(404\) \(u_id 901\)#', $output);
            $this->assertMatchesRegularExpression('#\[dry-run\] würde löschen: \S+/gesperrtchat \(gesperrt\) \(u_id 902\)#', $output);
            $this->assertStringContainsString('übersprungen, 404, aber Logins in den letzten 30 Tagen', $output, 'recent logins protect a chat');
            $this->assertStringNotContainsString('testchat', $output, 'existing chats are not mentioned');
            // bin/console runs without $_ENV, like in production: WEBKICKS_FETCH_URL must still be used
            $this->assertStringNotContainsString('webkicks.de', $output, 'only the fake Webkicks is asked');
            $this->assertSame(5, (int)TestDatabase::value("SELECT COUNT(*) AS n FROM userData"), 'nothing deleted');

            // --expect that doesn't match: aborted, exit code 1
            [$exit, $output] = $this->server->runConsole('cron:cleanup-chats', '--dry-run', '--expect=5');
            $this->assertSame(1, $exit, $output);
            $this->assertStringContainsString('ABGEBROCHEN, nichts gelöscht: 2 Chats wären gelöscht worden, erwartet waren 5', $output);

            // Option values are checked by the console
            [$exit, $output] = $this->server->runConsole('cron:cleanup-chats', '--dry-run', '--expect=zwei');
            $this->assertNotSame(0, $exit, $output);
        } finally {
            TestDatabase::reset();
        }
    }
}
