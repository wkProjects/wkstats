<?php
// Text embed: chats include this as <script src=".../textausgabe/<key>/<all|reg|guest>[/today]">
use WkStats\Embed;

require_once __DIR__ . '/../bootstrap.php';
header("Content-Type: text/javascript; charset=utf-8");

$account = Embed::account((string)($_GET['u'] ?? ''));
if ($account === null) {
    die("document.write('Ungültiger Chat!');");
}
Embed::sendCacheHeaders();

$counts = Embed::counts($account['u_id']);
$period = ($_GET['today'] ?? '') === "today" ? 'today' : 'total';
$logins = match ((string)($_GET['mode'] ?? '')) {
    'reg' => $counts["{$period}_reg"],
    'guest' => $counts["{$period}_guest"],
    default => $counts[$period],
};
echo "document.write('$logins');";
