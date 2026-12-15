<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\BufferedOutput;
use WkProjects\WebCore\Database;
use WkProjects\WebCore\Migrations;
use WkProjects\WebCore\PasswordReset;
use WkProjects\WebCore\SchemaDump;
use WkStats\Command\AuditNicknamesCommand;
use WkStats\News;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\TestEnv;

/** Exercise the release SQL with a frozen, populated 0007 database. */
final class AccountMigrationTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private const STEPS = [
        '0008-split-users-and-chats.sql',
        '0009-rename-cotd-chat-id.sql',
        '0010-rename-logins-chat-id.sql',
    ];

    private Database $db;
    private Migrations $migrations;

    protected function setUp(): void
    {
        $this->db = TestDatabase::scratch('split');
        $this->db->script((string)file_get_contents(self::ROOT . '/schema.sql'));
        $this->reverse();
        $this->migrations = new Migrations($this->db, self::ROOT . '/migrations');
        $this->db->script(<<<'SQL'
            INSERT INTO userData (u_id, u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_embed_key) VALUES
              (5, 'Müller', 2, 'kaffee', 'HaSh', 'Test@example.org', 12345, REPEAT('a',32)),
              (8, 'Andere', 1, 'anderer', 'x', '', 777, REPEAT('b',32)),
              (9, 'Dritte', 1, 'dritter', 'y', '', 888, REPEAT('c',32)),
              (41, 'Gone', 1, 'deleted', 'z', '', 999, REPEAT('d',32));
            UPDATE userData SET u_password_version = 3, u_registered_at = '2021-08-23 09:00:00',
              u_last_login = '2026-03-29 01:00:00', u_lastnews = 42, u_style = 4, u_invisible = 1,
              u_page = 'https://example.org/?x=1&amp;y=2', u_title = 'Kaffee ', u_name = 'Café',
              u_reset_hash = SHA2(REPEAT('a',64), 256), u_reset_expires = UNIX_TIMESTAMP() + 3600,
              u_login_failures = 5, u_login_locked_until = UNIX_TIMESTAMP() + 900 WHERE u_id = 5;
            UPDATE userData SET u_banned = 2 WHERE u_id = 8;
            INSERT INTO resetRequests (r_id, r_login, r_time) VALUES (9, 'Test@example.org', 777), (23, 'Andere', 888);
            INSERT INTO news (n_author, n_time, n_title, n_content) VALUES (5, 123, 'A', 'a'), (41, 234, 'B', 'b');
            INSERT INTO cotd (c_u_id, c_time) VALUES (5, 100), (41, 101);
            INSERT INTO logins (l_u_id, l_server, l_cid, l_user, l_gast) VALUES (5, 2, 'kaffee', 'Alice', '0'), (0, 1, '', '', '1');
            DELETE FROM userData WHERE u_id = 41;
            SQL);
    }

    protected function tearDown(): void
    {
        TestDatabase::dropScratch('split');
    }

    public function testForwardAndReverseKeepHistoryAndDeletedIdsReserved(): void
    {
        $before = SchemaDump::sql($this->db);
        $source = $this->db->all('SELECT * FROM userData ORDER BY u_id');
        $queue = $this->db->all('SELECT * FROM resetRequests ORDER BY r_id');
        $logins = $this->db->all('SELECT * FROM logins ORDER BY l_id');
        $featured = $this->db->all('SELECT * FROM cotd ORDER BY c_id');
        self::assertSame(self::STEPS, $this->migrations->migrate());
        self::assertSame([], $this->migrations->migrate());
        self::assertSame(file_get_contents(self::ROOT . '/schema.sql'), SchemaDump::sql($this->db));
        $this->assertCopy();
        self::assertSame([2, 2], array_values($this->db->one('SELECT u.banned, c.banned AS chat_ban FROM users u JOIN chats c ON c.master_id = u.id WHERE u.id = 8') ?? []));
        self::assertSame(['Test@example.org', null, null], array_column($this->db->all('SELECT mail_key FROM users ORDER BY id'), 'mail_key'));
        self::assertSame(['id' => 5, 'nick' => 'Müller'], (new PasswordReset($this->db))->accountForToken(str_repeat('a', 64)));
        self::assertSame([null, 'Müller'], array_column((new News($this->db))->latest(2), 'author'));
        self::assertSame([5, 41], array_column($this->db->all('SELECT c_chat_id FROM cotd ORDER BY c_id'), 'c_chat_id'));
        self::assertSame([5, 0], array_column($this->db->all('SELECT l_chat_id FROM logins ORDER BY l_id'), 'l_chat_id'));

        $this->reverse();
        self::assertSame($before, SchemaDump::sql($this->db));
        self::assertSame($source, $this->db->all('SELECT * FROM userData ORDER BY u_id'));
        self::assertSame($queue, $this->db->all('SELECT * FROM resetRequests ORDER BY r_id'));
        self::assertSame($logins, $this->db->all('SELECT * FROM logins ORDER BY l_id'));
        self::assertSame($featured, $this->db->all('SELECT * FROM cotd ORDER BY c_id'));
    }

    public function testAuditIncludesUnchangedNamesAndUsesPhpTrimAndDatabaseCollation(): void
    {
        $audit = new AuditNicknamesCommand($this->db);
        $out = new BufferedOutput();
        $this->db->query('UPDATE userData SET u_nick = ? WHERE u_id = 8', ["\0muller\t"]);
        $this->db->query('UPDATE userData SET u_nick = ? WHERE u_id = 9', [" \n\v"]);
        self::assertSame(1, $audit($out));
        $report = $out->fetch();
        self::assertStringContainsString('u_id 5 – Kollision in Gruppe 5', $report);
        self::assertStringContainsString('u_id 8 – geändert, Kollision in Gruppe 5', $report);
        self::assertStringContainsString('u_id 9 – geändert, leer', $report);
        $this->assertMigrationFails('Unresolved nicknames');
        self::assertSame("\0muller\t", $this->db->value('SELECT u_nick FROM userData WHERE u_id = 8'));
        $this->db->query("UPDATE userData SET u_nick = 'Andere' WHERE u_id = 8");
        $this->db->query('UPDATE userData SET u_nick = ? WHERE u_id = 9', ["\fDritte\f"]);
        self::assertSame(0, $audit($out), 'PHP trim preserves form feed');
        self::assertSame(self::STEPS, $this->migrations->migrate());
        $this->assertCopy();
    }

    public function testFinalInsertFailureRollsBackAllFourTablesAndCanRetry(): void
    {
        $script = (string)file_get_contents(self::ROOT . '/migrations/' . self::STEPS[0]);
        $this->db->script(explode('START TRANSACTION;', $script)[0]);
        $this->db->script("CREATE TRIGGER stop_copy BEFORE INSERT ON reset_requests FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Queue insert failed'");
        $this->assertMigrationFails('Queue insert failed');
        self::assertFalse($this->db->pdo()->inTransaction());
        self::assertSame(self::STEPS, $this->migrations->pending());
        $other = new Database(['name' => (string)$this->db->value('SELECT DATABASE()'), 'sslCaFile' => null] + TestEnv::database());
        foreach (['users', 'chats', 'user_chats', 'reset_requests'] as $table) {
            self::assertSame(0, $other->value("SELECT COUNT(*) FROM `$table`"));
        }
        $this->db->script('DROP TRIGGER stop_copy');
        self::assertSame(self::STEPS, $this->migrations->migrate());
        $this->assertCopy();
    }

    public function testCopyCommittedWithoutRecordRequiresVerificationAndRenamesCanReplay(): void
    {
        $this->db->script((string)file_get_contents(self::ROOT . '/migrations/' . self::STEPS[0]));
        $this->assertMigrationFails('Nonempty account tables');
        self::assertSame(self::STEPS, $this->migrations->pending());
        $this->assertCopy();
        $this->db->query('INSERT INTO schema_migrations (name) VALUES (?)', [self::STEPS[0]]);
        foreach (array_slice(self::STEPS, 1) as $step) {
            $this->db->script((string)file_get_contents(self::ROOT . '/migrations/' . $step));
        }
        self::assertSame(array_slice(self::STEPS, 1), $this->migrations->migrate());
        self::assertSame(file_get_contents(self::ROOT . '/schema.sql'), SchemaDump::sql($this->db));
        $this->assertCopy();
    }

    public function testRejectsMissingAndAmbiguousRenameColumns(): void
    {
        $this->db->script('ALTER TABLE cotd RENAME COLUMN c_u_id TO wrong');
        $this->assertMigrationFails('Unexpected cotd columns');
        $this->db->script('ALTER TABLE cotd RENAME COLUMN wrong TO c_u_id; ALTER TABLE logins ADD COLUMN l_chat_id int NOT NULL DEFAULT 0');
        $this->assertMigrationFails('Unexpected logins columns');
        self::assertSame([self::STEPS[2]], $this->migrations->pending());
    }

    public function testVerificationDetectsByteDifferencesAndWrongLinks(): void
    {
        $this->migrations->migrate();
        $this->db->script("UPDATE users SET nick = 'müller' WHERE id = 5;
            UPDATE chats SET title = 'Kaffee' WHERE id = 5;
            UPDATE reset_requests SET login = 'test@example.org' WHERE id = 9;
            UPDATE user_chats SET chat_id = 5 WHERE user_id = 8");
        self::assertSame([2, 1, 1], $this->mismatches());
    }

    public function testLaterCleanupIsSeparateAndLeavesCurrentDataIntact(): void
    {
        $this->migrations->migrate();
        $this->assertCopy();
        $cleanup = 'DROP TABLE IF EXISTS userData; DROP TABLE IF EXISTS resetRequests';
        $this->db->script($cleanup);
        $this->db->script($cleanup);
        self::assertSame(3, $this->db->value('SELECT COUNT(*) FROM user_chats'));
        self::assertSame(2, $this->db->value('SELECT COUNT(*) FROM reset_requests'));
        self::assertSame(['id' => 5, 'nick' => 'Müller'], (new PasswordReset($this->db))->accountForToken(str_repeat('a', 64)));
    }

    private function assertMigrationFails(string $message): void
    {
        try {
            $this->migrations->migrate();
            self::fail('Migration should have stopped');
        } catch (RuntimeException $e) {
            self::assertStringContainsString($message, $e->getMessage());
        }
    }

    private function assertCopy(): void
    {
        self::assertSame([0, 0, 0], $this->mismatches());
        $rows = $this->db->all("SELECT AUTO_INCREMENT AS next_id FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('userData', 'users', 'chats')");
        self::assertSame([42, 42, 42], array_column($rows, 'next_id'));
    }

    /** @return list<int> */
    private function mismatches(): array
    {
        $sql = (string)file_get_contents(self::ROOT . '/tools/account-migration/verify.sql');
        return array_map(intval(...), array_column($this->db->all($sql), 'n'));
    }

    private function reverse(): void
    {
        $this->db->script((string)file_get_contents(self::ROOT . '/tools/account-migration/reverse.sql'));
        $this->db->query('DELETE FROM schema_migrations WHERE name IN (?, ?, ?)', self::STEPS);
    }
}
