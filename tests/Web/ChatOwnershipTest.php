<?php

declare(strict_types=1);

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkProjects\WebCore\Database;
use WkStats\Accounts;
use WkStats\App;
use WkStats\Tests\Support\Browser;
use WkStats\Tests\Support\Response;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\TestEnv;
use WkStats\Tests\Support\WebTestCase;

/** Real member and counting requests with independent chat and user IDs. */
final class ChatOwnershipTest extends WebTestCase
{
    private const RESET = ['reset1' => '1', 'reset2' => '1', 'reset3' => '1'];
    private const DELETE = ['del1' => '1', 'del2' => '1', 'del3' => '1'];
    private const COUNT_HEADERS = ['Referer' => 'https://server1.webkicks.de/testchat/chat_st/Extra/', 'Sec-Fetch-Dest' => 'script'];

    protected function setUp(): void
    {
        TestDatabase::reset();
        parent::setUp();
        $this->assertRedirect($this->browser->login(" \ttester\n"), '/');
    }

    /** @param array<string, string> $fields */
    private function save(array $fields): Response
    {
        return $this->browser->submit('ucp', $fields + [
            'chat_id' => '101', 'verify' => TestDatabase::PASSWORD, 'email' => 'tester@example.org',
        ]);
    }

    /** Each user's ID now points at the other user's chat. */
    private function crossIds(): void
    {
        TestDatabase::pdo()->exec('UPDATE chats SET id = 103 - id;
            UPDATE user_chats SET chat_id = 103 - chat_id;
            UPDATE logins SET l_chat_id = 103 - l_chat_id WHERE l_chat_id > 0;
            UPDATE cotd SET c_chat_id = 103 - c_chat_id');
    }

    public function testCrossedIdsReadAndChangeOnlyTheManagedChat(): void
    {
        $this->crossIds();
        $other = TestDatabase::row('SELECT * FROM chats WHERE id = 1');
        $stats = $this->browser->get('statistik')->body;
        $this->assertStringContainsString('server1 / testchat', $stats);
        $this->assertStringContainsString('Logins in diesem Chat:</td><td>5', $stats);
        $this->assertStringContainsString('Alice', $stats);
        $this->assertStringNotContainsString('Carol', $stats);
        $this->assertStringContainsString('name="chat_id" value="2"', $this->browser->get('ucp')->body);
        $this->assertSame(303, $this->save(['chat_id' => '2', 'title' => 'New', 'style' => '4'] + self::RESET)->status);
        $this->assertSame('New', TestDatabase::value('SELECT title FROM chats WHERE id = 2'));
        $this->assertSame(4, TestDatabase::value('SELECT style FROM users WHERE id = 1'));
        $this->assertGreaterThanOrEqual(time() - 10, TestDatabase::value('SELECT counting_since FROM chats WHERE id = 2'));
        $this->assertSame(0, TestDatabase::value('SELECT COUNT(*) FROM logins WHERE l_chat_id = 2'));
        $this->assertStringContainsString('Herzlich willkommen, tester', $this->browser->get('/')->body);
        $this->assertSame(303, $this->save(['chat_id' => '2'] + self::DELETE)->status);
        $this->assertNull(TestDatabase::row('SELECT id FROM chats WHERE id = 2'));
        $this->assertSame($other, TestDatabase::row('SELECT * FROM chats WHERE id = 1'));
        $this->assertSame('Carol', TestDatabase::value('SELECT l_user FROM logins WHERE l_chat_id = 1'));
    }

    public function testMissingMembershipDeniesChatPagesEvenWhenIdsMatch(): void
    {
        $this->crossIds();
        TestDatabase::run('DELETE FROM user_chats WHERE user_id = 1');
        foreach (['codes', 'statistik', 'ucp'] as $page) {
            $response = $this->browser->get($page);
            $this->assertSame(403, $response->status);
            $this->assertStringNotContainsString('server2 / anderer', $response->body);
        }
        $this->assertOk($this->browser->get('/'));
    }

    public function testSharedMasterCannotDeleteAndRemainsSignedIn(): void
    {
        TestDatabase::run('INSERT INTO user_chats (user_id, chat_id) VALUES (2,101)');
        $before = TestDatabase::row('SELECT * FROM users WHERE id = 1');
        $response = $this->save(self::DELETE + self::RESET + ['email' => 'new@example.org', 'style' => '3']);
        $this->assertSame(422, $response->status);
        $this->assertStringContainsString('Master eines Chats', $response->body);
        $this->assertSame($before, TestDatabase::row('SELECT * FROM users WHERE id = 1'));
        $this->assertSame(3, TestDatabase::value('SELECT COUNT(*) FROM user_chats'));
        $this->assertSame(5, TestDatabase::value('SELECT COUNT(*) FROM logins WHERE l_chat_id = 101'));
        $this->assertOk($this->browser->get('ucp'));
    }

    public function testDeletingAManagerOnlyRemovesTheirSoleChat(): void
    {
        TestDatabase::run('INSERT INTO user_chats (user_id, chat_id) VALUES (1,102)');
        $this->assertSame(303, $this->save(self::DELETE)->status);
        $this->assertSame(2, TestDatabase::value('SELECT id FROM users'));
        $this->assertSame(['id' => 102, 'master_id' => 2], TestDatabase::row('SELECT id, master_id FROM chats'));
        $this->assertSame(['user_id' => 2, 'chat_id' => 102], TestDatabase::row('SELECT * FROM user_chats'));
        $this->assertSame('Carol', TestDatabase::value('SELECT l_user FROM logins WHERE l_chat_id = 102'));
        $this->assertSame(6, TestDatabase::value('SELECT COUNT(*) FROM logins WHERE l_chat_id = 0'));
        $this->assertRedirect($this->browser->login(TestDatabase::OTHER_NICK, 'anderes123'), '/');
        $this->assertStringNotContainsString('server1/testchat', $this->browser->get('/')->body, 'deleted featured chat');
    }

    public function testCleanupRechecksActivityAndAnOldTabCannotResetTheNextChat(): void
    {
        TestDatabase::run('INSERT INTO user_chats (user_id, chat_id) VALUES (1,102)');
        $token = $this->browser->csrfToken();
        $accounts = new Accounts(new Database(TestEnv::database() + ['sslCaFile' => null]));
        $this->assertFalse($accounts->deleteChat(101, 90));
        $this->assertTrue($accounts->deleteChat(101));
        $this->assertStringContainsString('server2 / anderer', $this->browser->get('statistik')->body);
        $response = $this->browser->post('ucp', self::RESET + ['token' => $token, 'chat_id' => '101', 'verify' => TestDatabase::PASSWORD]);
        $this->assertSame('/', $response->header('Location'));
        $this->assertSame('Carol', TestDatabase::value('SELECT l_user FROM logins WHERE l_chat_id = 102'));
    }

    public function testAccountAndCountingBansAreIndependent(): void
    {
        TestDatabase::run('UPDATE chats SET banned = 2 WHERE id = 101');
        $this->assertOk($this->browser->get('statistik'));
        $this->assertStringContainsString('Ungültig', $this->browser->get('__count.php', self::COUNT_HEADERS)->body);
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_user = 'Extra'"));
        TestDatabase::run('UPDATE users SET banned = 2 WHERE id = 1');
        TestDatabase::run('UPDATE chats SET banned = 0 WHERE id = 101');
        $this->assertSame(403, $this->browser->get('statistik')->status);
        $this->assertStringContainsString('Gültig', $this->browser->get('__count.php', self::COUNT_HEADERS)->body);
    }

    public function testCliHasNoMemberOrChat(): void
    {
        $app = App::fromEnvironment(['COOLIFY_URL' => 'https://example.org', 'MAILER_DSN' => 'null://null'], []);
        $this->assertNull($app->user());
        $this->assertNull($app->chat());
    }

    /** @return iterable<string, array{string}> */
    public static function concurrentChanges(): iterable
    {
        yield 'password version' => ['SET NEW.password_version = OLD.password_version + 1'];
        yield 'case-only email' => ["SET NEW.mail = 'Tester@example.org'"];
        yield 'lost membership' => ['DELETE FROM user_chats WHERE user_id = OLD.id'];
    }

    #[DataProvider('concurrentChanges')]
    public function testChangedStateAfterConfirmationRollsBackTheWholeForm(string $change): void
    {
        // Simulate the concurrent change at the very end of Auth::confirm(), after it checked credentials.
        TestDatabase::run("CREATE TRIGGER stale BEFORE UPDATE ON users FOR EACH ROW
            IF OLD.login_failures > 0 AND NEW.login_failures = 0 THEN $change; END IF");
        $original = TestDatabase::value('SELECT password FROM users WHERE id = 1');
        $response = $this->save(self::RESET + ['email' => 'new@example.org', 'style' => '3', 'title' => 'New',
            'newpass1' => 'changed123', 'newpass2' => 'changed123']);
        $this->assertSame(303, $response->status);
        $this->assertSame('/', $response->header('Location'));
        $this->assertNull($this->browser->cookie('PHPSESSID'));
        $this->assertSame($original, TestDatabase::value('SELECT password FROM users WHERE id = 1'));
        $this->assertSame(0, TestDatabase::value('SELECT style FROM users WHERE id = 1'));
        $this->assertNotSame('new@example.org', TestDatabase::value('SELECT mail FROM users WHERE id = 1'));
        $this->assertSame('Test & Co', TestDatabase::value('SELECT title FROM chats WHERE id = 101'));
        $this->assertSame(5, TestDatabase::value('SELECT COUNT(*) FROM logins WHERE l_chat_id = 101'));
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function countingRaces(): iterable
    {
        yield 'count before reset' => [true, false];
        yield 'count after reset' => [false, false];
        yield 'count before deletion' => [true, true];
        yield 'count after deletion' => [false, true];
    }

    #[DataProvider('countingRaces')]
    public function testCountDuringProfileChange(bool $countFirst, bool $delete): void
    {
        $post = ($delete ? self::DELETE : self::RESET) + [
            'chat_id' => '101', 'token' => $this->browser->csrfToken(), 'verify' => TestDatabase::PASSWORD,
        ];
        $count = fn () => (new Browser($this->server))->begin('__count.php', self::COUNT_HEADERS);
        $save = fn () => $this->browser->begin('ucp', post: $post);
        $pause = $countFirst ? 'INSERT ON logins' : ($delete ? 'DELETE ON chats' : 'UPDATE ON chats');
        TestDatabase::run("CREATE TRIGGER pause BEFORE $pause FOR EACH ROW
            DO GET_LOCK(CONCAT(DATABASE(), '.pause'), 20), RELEASE_LOCK(CONCAT(DATABASE(), '.pause'))");
        $this->assertSame(1, TestDatabase::value("SELECT GET_LOCK(CONCAT(DATABASE(), '.pause'), 0)"));
        try {
            $first = $countFirst ? $count() : $save();
            $this->waitFor("SELECT 1 FROM information_schema.PROCESSLIST WHERE DB = DATABASE() AND STATE = 'User lock'");
            $second = $countFirst ? $save() : $count();
            $this->waitFor("SELECT 1 FROM information_schema.INNODB_TRX t JOIN information_schema.PROCESSLIST p ON p.ID = t.trx_mysql_thread_id
                WHERE p.DB = DATABASE() AND t.trx_state = 'LOCK WAIT'");
        } finally {
            TestDatabase::value("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '.pause'))");
        }
        [$counted, $saved] = $countFirst ? [$first(), $second()] : [$second(), $first()];
        $this->assertOk($counted);
        $this->assertSame('', $this->server->newErrors());
        $this->assertSame(303, $saved->status);
        $this->assertStringContainsString(!$countFirst && $delete ? 'Ungültig' : 'Gültig', $counted->body);
        $this->assertSame(!$countFirst && !$delete ? 1 : 0, TestDatabase::value('SELECT COUNT(*) FROM logins WHERE l_chat_id = 101'));
        $this->assertNull(TestDatabase::row("SELECT l_id FROM logins WHERE l_chat_id = 0 AND (l_user <> '' OR l_cid <> '')"));
        $this->assertSame('Carol', TestDatabase::value('SELECT l_user FROM logins WHERE l_chat_id = 102'));
    }

    private function waitFor(string $query): void
    {
        for ($i = 0; $i < 50; $i++) {
            if (TestDatabase::value($query) !== null) {
                return;
            }
            usleep(200_000);
        }
        $this->fail("Expected lock not observed for query $query");
    }
}
