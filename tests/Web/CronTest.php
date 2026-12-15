<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/**
 * Cron jobs (bin/console). cron:cleanup-chats asks the fake Webkicks of tests/Support/router.php: chats named
 * "gibtsnicht…" don't exist, "gesperrt…" are blocked, all others exist. Its real runs log to the table cron_logs
 * (WkStats\CronLog).
 */
final class CronTest extends WebTestCase
{
    /** @return array<string, array{string}> */
    public static function commands(): array
    {
        $commands = ['cron:chatderwoche', 'cron:password-resets', 'cron:cleanup-chats', 'cron:cleanup-sessions'];
        return array_combine($commands, array_map(fn ($c) => [$c], $commands));
    }

    #[DataProvider('commands')]
    public function testRunsCleanly(string $command): void
    {
        $this->runConsole($command);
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
        $this->assertNotNull(TestDatabase::row("SELECT c_chat_id FROM cotd WHERE c_time > UNIX_TIMESTAMP() - 60"));
    }

    public function testSessionCleanupDeletesOnlyExpiredSessions(): void
    {
        TestDatabase::pdo()->exec("DELETE FROM sessions; INSERT INTO sessions (sess_id, sess_data, sess_lifetime, sess_time) VALUES
            ('abgelaufen', '', UNIX_TIMESTAMP() - 1, UNIX_TIMESTAMP() - 1500), ('aktiv', '', UNIX_TIMESTAMP() + 600, UNIX_TIMESTAMP())");
        $this->assertStringContainsString('1 abgelaufene Sitzungen gelöscht', $this->runConsole('cron:cleanup-sessions'));
        $this->assertSame('aktiv', TestDatabase::value('SELECT GROUP_CONCAT(sess_id) FROM sessions'));
        TestDatabase::pdo()->exec('DELETE FROM sessions');
    }

    public function testNoChatOfTheWeekWithoutRecentLogins(): void
    {
        TestDatabase::reset();
        TestDatabase::pdo()->exec("DELETE FROM logins; DELETE FROM cotd");
        $this->runConsole('cron:chatderwoche');
        $this->assertNull(TestDatabase::row("SELECT c_chat_id FROM cotd"));
        TestDatabase::reset();
    }

    public function testCleanupDryRunListsGoneChatsAndDeletesNothing(): void
    {
        $this->insertCleanupChats();

        try {
            $output = $this->runConsole('cron:cleanup-chats', '--dry-run');
            $this->assertMatchesRegularExpression('#\[dry-run\] würde löschen: \S+/gibtsnichtmehr \(404\) \(chat_id 901\)#', $output);
            $this->assertMatchesRegularExpression('#\[dry-run\] würde löschen: \S+/gesperrtchat \(gesperrt\) \(chat_id 902\)#', $output);
            $this->assertStringContainsString('übersprungen, 404, aber Logins in den letzten 90 Tagen', $output, 'recent logins protect a chat');
            $this->assertStringNotContainsString('testchat', $output, 'existing chats are not mentioned');
            // bin/console runs without $_ENV, like in production: WEBKICKS_FETCH_URL must still be used
            $this->assertStringNotContainsString('webkicks.de', $output, 'only the fake Webkicks is asked');
            $this->assertSame(5, (int)TestDatabase::value("SELECT COUNT(*) AS n FROM chats"), 'nothing deleted');
            $this->assertSame(0, (int)TestDatabase::value("SELECT COUNT(*) FROM cron_logs"), 'a dry run logs nothing');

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

    public function testCleanupDeletesGoneChatsAndLogsIt(): void
    {
        $this->insertCleanupChats();
        // An existing manager also has a live chat. An additional manager has only the missing chat.
        TestDatabase::run("INSERT INTO users (id, nick, password, mail) VALUES (94, 'zweiter', '', '')");
        TestDatabase::run('INSERT INTO user_chats (user_id, chat_id) VALUES (1,901), (94,901)');
        TestDatabase::run("INSERT INTO logins (l_chat_id, l_server, l_cid, l_user, l_gast, l_timestamp) VALUES (901, 3, 'gibtsnichtmehr', 'Alt', 0, NOW() - INTERVAL 100 DAY)");
        TestDatabase::pdo()->exec("DELETE FROM cron_logs");
        TestDatabase::pdo()->exec("INSERT INTO cron_logs (timestamp, command, message) VALUES (NOW() - INTERVAL 91 DAY, 'cron:cleanup-chats', 'alt')");
        TestDatabase::pdo()->exec("INSERT INTO cron_logs (timestamp, command, message) VALUES (NOW() - INTERVAL 89 DAY, 'cron:cleanup-chats', 'neu')");

        try {
            $output = $this->runConsole('cron:cleanup-chats', '-v');

            $this->assertStringContainsString('1 alte Log-Einträge gelöscht', $output);
            $this->assertMatchesRegularExpression('#gelöscht: \S+/gibtsnichtmehr \(404\) \(chat_id 901\)#', $output);
            $this->assertSame(3, (int)TestDatabase::value("SELECT COUNT(*) FROM chats"), 'the two gone chats are deleted');
            $this->assertNull(TestDatabase::row("SELECT id FROM chats WHERE id IN (901, 902)"));
            $this->assertSame('1,2,93', TestDatabase::value('SELECT GROUP_CONCAT(id ORDER BY id) FROM users'));
            $this->assertSame(0, TestDatabase::value('SELECT COUNT(*) FROM user_chats WHERE chat_id IN (901, 902)'));
            $this->assertSame(1, TestDatabase::value("SELECT COUNT(*) FROM logins WHERE l_server = 3 AND l_chat_id = 0 AND l_cid = '' AND l_user = ''"));
            $this->assertSame(5, TestDatabase::value('SELECT COUNT(*) FROM logins WHERE l_chat_id = 101'));

            $statement = TestDatabase::pdo()->prepare("SELECT command, message FROM cron_logs ORDER BY id");
            $statement->execute();
            $log = array_map(static fn (array $row): string => "{$row['command']} {$row['message']}", $statement->fetchAll());
            $this->assertCount(4, $log, implode("\n", $log));
            $this->assertSame('cron:cleanup-chats neu', $log[0], 'entries older than 90 days are deleted');
            $this->assertStringStartsWith('cron:cleanup-chats übersprungen, 404, aber Logins in den letzten 90 Tagen: ', $log[1]);
            $this->assertMatchesRegularExpression('#^cron:cleanup-chats gelöscht: \S+/gibtsnichtmehr \(404\) \(chat_id 901\)$#', $log[2]);
            $this->assertMatchesRegularExpression('#^cron:cleanup-chats gelöscht: \S+/gesperrtchat \(gesperrt\) \(chat_id 902\)$#', $log[3]);
        } finally {
            TestDatabase::reset();
        }
    }

    /** 901 and 902 are gone (404, blocked), 903 too, but it had a login 60 days ago */
    private function insertCleanupChats(): void
    {
        TestDatabase::run("INSERT INTO users (id, nick, password, mail) VALUES (91, 'weg', '', ''), (92, 'zu', '', ''), (93, 'aktiv', '', '')");
        $insert = TestDatabase::pdo()->prepare("INSERT INTO chats (id, master_id, server, chat, counting_since, embed_key) VALUES (?, ?, ?, ?, 0, ?)");
        $insert->execute([901, 91, 3, 'gibtsnichtmehr', str_repeat('a', 32)]);
        $insert->execute([902, 92, 4, 'gesperrtchat', str_repeat('b', 32)]);
        $insert->execute([903, 93, 3, 'gibtsnichtaktiv', str_repeat('c', 32)]);
        TestDatabase::run("INSERT INTO user_chats (user_id, chat_id) VALUES (91,901), (92,902), (93,903)");
        TestDatabase::pdo()->exec("INSERT INTO logins (l_chat_id, l_server, l_cid, l_user, l_gast, l_timestamp, l_valid) VALUES (903, 3, 'gibtsnichtaktiv', 'Dora', 0, NOW() - INTERVAL 60 DAY, 1)");
    }
}
