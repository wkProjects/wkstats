<?php

declare(strict_types=1);

// Fills the local DDEV database with generated test data: chats, logins over the last months, news and a
// chat of the week. No real data. Run: ddev seed
// Deletes the existing content of these tables first, so it refuses to run outside DDEV.

use WkProjects\WebCore\Database;
use WkProjects\WebCore\Password;
use WkStats\App;
use WkStats\Embed;

/**
 * Insert the collected login rows in one statement and empty the list.
 *
 * @param list<list<mixed>> $rows
 */
function insertLogins(Database $db, array &$rows): void
{
    if ($rows === []) {
        return;
    }
    $sql = "INSERT INTO logins (l_chat_id, l_server, l_cid, l_user, l_gast, l_timestamp, l_valid) VALUES "
        . implode(',', array_fill(0, count($rows), '(?,?,?,?,?,FROM_UNIXTIME(?),?)'));
    $db->query($sql, array_merge(...$rows));
    $rows = [];
}

/** @var App $app */
$app = require __DIR__ . '/../bootstrap.php';

if (getenv('IS_DDEV_PROJECT') !== 'true') {
    fwrite(STDERR, "Nur in DDEV: dieses Script löscht alle aktuellen Konten, Chats, Sitzungen, Logins, News und Reset-Anfragen.\n");
    exit(1);
}

const LOGIN_NICK = 'test';
const LOGIN_PASSWORD = 'test1234';
const DAYS = 120;   // logins reach back this far (more than Toplist::DAYS and the two chart months)

mt_srand(20261122);   // same data on every run
$db = $app->db;
foreach (['logins', 'user_chats', 'chats', 'users', 'news', 'cotd', 'reset_requests', 'sessions'] as $table) {
    $db->query("TRUNCATE TABLE `$table`");
}

// Chats: [nick, server, chat, title, name, own login page, hidden from the toplist, activity (logins per day)]
$chats = [
    [LOGIN_NICK, 1, 'testchat', 'Der Testchat', 'Testchat', '', 0, 40],
    ['kaffee', 2, 'kaffee', 'Kaffee & Kuchen <am Nachmittag>', 'Kaffee & Co', 'https://example.org/login?chat=kaffee&x=1', 0, 120],
    ['nachteule', 1, 'nachteulen', 'Die Nachteulen', '', '', 0, 75],
    ['sonne', 3, 'sonne', '', 'Sonnenschein', '', 0, 30],
    ['quiz', 4, 'quizrunde', 'Quizrunde – jeden Abend', 'Quiz', '', 0, 55],
    ['versteckt', 2, 'geheim', 'Versteckter Chat', '', '', 1, 90],
];
for ($i = 1; $i <= 14; $i++) {
    $chats[] = ["chatter$i", 1 + $i % 4, "chat$i", $i % 3 ? "Chat Nummer $i" : '', '', '', 0, max(1, 25 - $i)];
}

// Use separate ID ranges so a chat lookup by user ID is visible during development.
$db->query('ALTER TABLE chats AUTO_INCREMENT = 101');
$insertUser = 'INSERT INTO users (nick, password, mail) VALUES (?, ?, ?)';
$insertChat = 'INSERT INTO chats (master_id, server, chat, counting_since, title, name, page, invisible, embed_key) VALUES (?,?,?,?,?,?,?,?,?)';
$hash = Password::hash(LOGIN_PASSWORD);
$start = time() - DAYS * 86400;
$ids = [];
foreach ($chats as [$nick, $server, $chat, $title, $name, $page, $hidden, $perDay]) {
    $db->query($insertUser, [$nick, $hash, "$nick@example.org"]);
    $userId = $db->insertId();
    $author ??= $userId;
    $db->query($insertChat, [$userId, $server, $chat, $start, $title, $name, $page, $hidden, Embed::key()]);
    $chatId = $db->insertId();
    $db->query('INSERT INTO user_chats (user_id, chat_id) VALUES (?, ?)', [$userId, $chatId]);
    $ids[] = [$chatId, $server, $chat, $perDay];
}

// Logins: per chat and day around its activity, ~20 % guests, a few anonymous (Do Not Track) and invalid ones
$nicks = ['Anna', 'Ben', 'Clara', 'David', 'Emma', 'Felix', 'Greta', 'Hannes', 'Ida', 'Jonas', 'Kim', 'Lena', 'Mats', 'Nora', 'Ole', 'Pia', '<b>Frech</b>'];
$rows = [];
$now = time();
foreach ($ids as [$id, $server, $chat, $perDay]) {
    for ($day = DAYS; $day >= 0; $day--) {
        $count = mt_rand((int)($perDay * 0.6), (int)($perDay * 1.4));
        for ($n = 0; $n < $count; $n++) {
            $time = $now - $day * 86400 - mt_rand(0, 86399);
            if ($time > $now) {
                continue;   // today: only up to now
            }
            $guest = mt_rand(1, 100) <= 20;
            $user = $guest ? 'Gast' . mt_rand(1, 999) : (mt_rand(1, 100) <= 3 ? '- anonym -' : $nicks[mt_rand(0, count($nicks) - 1)]);
            $rows[] = [$id, $server, $chat, $user, $guest ? '1' : '0', $time, mt_rand(1, 100) <= 5 ? 0 : 1];
            if (count($rows) >= 500) {
                insertLogins($db, $rows);
            }
        }
    }
}
insertLogins($db, $rows);

$insertNews = "INSERT INTO news (n_author, n_time, n_title, n_content) VALUES (?,?,?,?)";
$db->query($insertNews, [$author, $now - 20 * 86400, 'Willkommen', "Das hier sind Testdaten :-)\nMehr unter [url=https://example.org]example.org[/url]."]);
$db->query($insertNews, [$author, $now - 2 * 86400, 'Neue Topliste', "Die Topliste ist jetzt schneller ;-)\nZweite Zeile."]);
$db->query("INSERT INTO cotd (c_chat_id, c_time) VALUES (?, ?)", [$ids[1][0], $now - 86400]);

$logins = (int)$db->value("SELECT COUNT(*) FROM logins");
echo count($chats) . " Chats, $logins Logins.\n";
echo "Login: " . LOGIN_NICK . " / " . LOGIN_PASSWORD . "\n";
