<?php

declare(strict_types=1);

namespace WkStats\Tests\Support;

use PDO;
use WkProjects\WebCore\Database;
use WkStats\Embed;
use WkProjects\WebCore\Password;

/** Creates the test database from schema.sql and fills it with a small, known data set. */
final class TestDatabase
{
    public const NICK = 'tester';
    public const PASSWORD = 'geheim123';
    public const OTHER_NICK = 'andere';
    public const USER_ID = 1;
    public const OTHER_USER_ID = 2;
    public const CHAT_ID = 101;
    public const OTHER_CHAT_ID = 102;

    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $db = TestEnv::database();
            self::$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // like the application (Database): timestamps in the tests' SQL are UTC
                \Pdo\Mysql::ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
            ]);
        }
        return self::$pdo;
    }

    public static function reset(): void
    {
        $name = TestEnv::database()['name'];
        $pdo = self::pdo();
        $pdo->exec("DROP DATABASE IF EXISTS `{$name}`");
        $pdo->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $pdo->exec("USE `{$name}`");
        // the whole dump in one go: pdo_mysql runs multiple statements and throws on an error in any of them
        $pdo->exec((string) file_get_contents(dirname(__DIR__, 2) . '/schema.sql'));
        self::seed($pdo);
    }

    /**
     * An empty database of its own on the test server, beside the test database: "wkstats_<purpose>_test" for
     * TEST_DB_NAME=wkstats_test. Deleted first if it exists; drop it with dropScratch() when done.
     */
    public static function scratch(string $purpose): Database
    {
        $settings = TestEnv::database();
        $name = substr($settings['name'], 0, -strlen('_test')) . "_{$purpose}_test";
        self::dropScratch($purpose);
        self::pdo()->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        return new Database(['name' => $name, 'sslCaFile' => null] + $settings);
    }

    public static function dropScratch(string $purpose): void
    {
        $name = substr(TestEnv::database()['name'], 0, -strlen('_test')) . "_{$purpose}_test";
        self::pdo()->exec("DROP DATABASE IF EXISTS `{$name}`");
    }

    /**
     * The first row, or null if there is none.
     *
     * @param list<mixed> $params
     * @return array<string, mixed>|null
     */
    public static function row(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * The first column of the first row, or null if there is no row (e.g. a COUNT(*)).
     *
     * @param list<mixed> $params
     */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * A statement without result (INSERT, UPDATE, DELETE).
     *
     * @param list<mixed> $params
     */
    public static function run(string $sql, array $params = []): void
    {
        self::query($sql, $params);
    }

    private static function seed(PDO $pdo): void
    {
        $now = time();
        $insertUser = $pdo->prepare("INSERT INTO users (id, nick, password, mail) VALUES (?,?,?,?)");
        $insertUser->execute([self::USER_ID, self::NICK, Password::hash(self::PASSWORD), 'tester@example.org']);
        $insertUser->execute([self::OTHER_USER_ID, self::OTHER_NICK, Password::hash('anderes123'), '']);

        $insertChat = $pdo->prepare("INSERT INTO chats (id, master_id, server, chat, counting_since, title, name, page, embed_key) VALUES (?,?,?,?,?,?,?,?,?)");
        $insertChat->execute([self::CHAT_ID, self::USER_ID, 1, 'testchat', $now - 400 * 86400, 'Test & Co', 'Testchat', 'https://example.org/login?a=1&b=2', md5(self::NICK . '%1%testchat')]);
        $insertChat->execute([self::OTHER_CHAT_ID, self::OTHER_USER_ID, 2, 'anderer', $now - 100 * 86400, '', '', '', Embed::key()]);
        $pdo->exec('INSERT INTO user_chats (user_id, chat_id) SELECT master_id, id FROM chats');

        $insertLogin = $pdo->prepare("INSERT INTO logins (l_chat_id, l_server, l_cid, l_user, l_gast, l_timestamp, l_valid) VALUES (?,?,?,?,?,FROM_UNIXTIME(?),1)");
        // [chat ID, server, chat, nickname, guest, days ago]
        $logins = [
            [self::CHAT_ID, 1, 'testchat', 'Alice', 0, 0],
            [self::CHAT_ID, 1, 'testchat', 'Bob', 0, 0],
            [self::CHAT_ID, 1, 'testchat', 'Gast1', 1, 0],
            [self::CHAT_ID, 1, 'testchat', 'Alice', 0, 3],
            [self::CHAT_ID, 1, 'testchat', '<script>x</script>', 0, 5],
            [self::OTHER_CHAT_ID, 2, 'anderer', 'Carol', 0, 1],
            // Anonymised login of a deleted chat: only in the overall numbers (Mediadaten)
            [0, 4, '', '', 1, 10],
        ];
        // A minute ago (the detail statistics' tests end their range at the current minute), but not before
        // midnight German time, or "today" would be yesterday in the first minute of the day. Explicit time zone:
        // the seed runs before WebTestCase::setUp() sets it.
        $todayStart = (new \DateTimeImmutable("@$now"))->setTimezone(new \DateTimeZone('Europe/Berlin'))->setTime(0, 0)->getTimestamp();
        $latest = max($now - 60, $todayStart);
        foreach ($logins as [$chatId, $server, $chat, $user, $guest, $daysAgo]) {
            $t = $latest - $daysAgo * 86400;
            $insertLogin->execute([$chatId, $server, $chat, $user, (string)$guest, $t]);
        }
        $pdo->prepare("INSERT INTO cotd (c_chat_id, c_time) VALUES (?, ?)")->execute([self::CHAT_ID, $now - 86400]);
        $pdo->prepare("INSERT INTO news (n_author, n_time, n_title, n_content) VALUES (?,?,?,?)")
            ->execute([self::USER_ID, $now - 3600, 'Testnews', "Erste Zeile :-)\n[url=https://example.org]Link[/url]"]);
    }

    /** @param list<mixed> $params */
    private static function query(string $sql, array $params): \PDOStatement
    {
        $statement = self::pdo()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
