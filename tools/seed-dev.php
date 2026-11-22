<?php
// Fills the local DDEV database with generated test data: chats, logins over the last months, the running
// counters in `stats` and `statsMonth`, news and a chat of the week. No real data. Run: ddev seed
// Deletes the existing content of these tables first, so it refuses to run outside DDEV.

use WkStats\Database;
use WkStats\Embed;
use WkStats\Password;

/**
 * Insert the collected login rows in one statement and empty the list.
 *
 * @param list<list<mixed>> $rows
 */
function insertLogins(PDO $pdo, array &$rows): void
{
    if ($rows === []) {
        return;
    }
    $sql = "INSERT INTO logins (l_u_id, l_server, l_cid, l_user, l_gast, l_timestamp, l_valid) VALUES "
        . implode(',', array_fill(0, count($rows), '(?,?,?,?,?,FROM_UNIXTIME(?),?)'));
    $pdo->prepare($sql)->execute(array_merge(...$rows));
    $rows = [];
}

require_once __DIR__ . '/../bootstrap.php';

if (getenv('IS_DDEV_PROJECT') !== 'true') {
    fwrite(STDERR, "Nur in DDEV: dieses Script löscht die Tabellen userData, logins, stats, statsMonth, news und cotd.\n");
    exit(1);
}

const LOGIN_NICK = 'test';
const LOGIN_PASSWORD = 'test1234';
const DAYS = 120;   // logins reach back this far (more than Toplist::DAYS and the two chart months)

mt_srand(20261122);   // same data on every run
$pdo = Database::connection();
foreach (['logins', 'userData', 'stats', 'statsMonth', 'news', 'cotd', 'resetRequests'] as $table) {
    $pdo->exec("TRUNCATE TABLE `$table`");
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

$insertUser = $pdo->prepare("INSERT INTO userData (u_nick, u_server, u_chat, u_pass, u_mail, u_time, u_title, u_name, u_page, u_invisible, u_desc, u_embed_key) VALUES (?,?,?,?,?,?,?,?,?,?,'',?)");
$hash = Password::hash(LOGIN_PASSWORD);
$start = time() - DAYS * 86400;
$ids = [];
foreach ($chats as [$nick, $server, $chat, $title, $name, $page, $hidden, $perDay]) {
    $insertUser->execute([$nick, $server, $chat, $hash, "$nick@example.org", $start, $title, $name, $page, $hidden, Embed::key($nick, $server, $chat)]);
    $ids[] = [(int)$pdo->lastInsertId(), $server, $chat, $perDay];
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
                insertLogins($pdo, $rows);
            }
        }
    }
}
insertLogins($pdo, $rows);

// Running counters, derived from the logins so all pages agree
$pdo->exec("INSERT INTO stats (s_server, s_logins, s_rlogins, s_glogins, s_chats, s_tlogins, s_trlogins, s_tglogins)
    SELECT s.n, COALESCE(l.total, 0), COALESCE(l.regs, 0), COALESCE(l.guests, 0), COALESCE(c.chats, 0), 0, 0, 0
    FROM (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4) s
    LEFT JOIN (SELECT l_server, COUNT(*) total, SUM(l_gast = '0') regs, SUM(l_gast = '1') guests FROM logins WHERE l_valid = 1 GROUP BY l_server) l ON l.l_server = s.n
    LEFT JOIN (SELECT u_server, COUNT(*) chats FROM userData GROUP BY u_server) c ON c.u_server = s.n");
$perDay = [];
foreach ($pdo->query("SELECT UNIX_TIMESTAMP(l_timestamp) AS t FROM logins WHERE l_valid = 1") as $row) {
    $key = date('Y_m_d', (int)$row['t']);   // German date, like __count.php
    $perDay[$key] = ($perDay[$key] ?? 0) + 1;
}
$insertDay = $pdo->prepare("INSERT INTO statsMonth (day, logins) VALUES (?, ?)");
foreach ($perDay as $day => $count) {
    $insertDay->execute([$day, $count]);
}

$author = $ids[0][0];
$insertNews = $pdo->prepare("INSERT INTO news (n_author, n_time, n_title, n_content) VALUES (?,?,?,?)");
$insertNews->execute([$author, $now - 20 * 86400, 'Willkommen', "Das hier sind Testdaten :-)\nMehr unter [url=https://example.org]example.org[/url]."]);
$insertNews->execute([$author, $now - 2 * 86400, 'Neue Topliste', "Die Topliste ist jetzt schneller ;-)\nZweite Zeile."]);
$pdo->prepare("INSERT INTO cotd (c_u_id, c_time) VALUES (?, ?)")->execute([$ids[1][0], $now - 86400]);

$logins = (int)$pdo->query("SELECT COUNT(*) FROM logins")->fetchColumn();
echo count($chats) . " Chats, $logins Logins, " . count($perDay) . " Tage in statsMonth.\n";
echo "Login: " . LOGIN_NICK . " / " . LOGIN_PASSWORD . "\n";
