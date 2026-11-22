<?php
use WkStats\Accounts;
use WkStats\Cron;
use WkStats\Database;

// Deletes chats that no longer exist on Webkicks (HTTP 404) or are blocked ("Chat gesperrt.").
// Network errors, timeouts and any other status are skipped, never treated as "chat gone".
// Chats with logins in the last ACTIVE_DAYS days are never deleted: the logins come from the chat itself,
// so it exists (e.g. stored as "Kaffee" while Webkicks, which is case-sensitive, only knows "kaffee").
// php web/cron/cleanup_chats.php --dry-run    lists what would happen, deletes nothing.
// php web/cron/cleanup_chats.php --expect=N   after checking a dry run: deletes only if exactly N chats are due,
//                                             also above MAX_DELETIONS_PER_RUN.
ignore_user_abort(true);

require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();

// Safety net: if more chats look gone than this in one run, Webkicks is probably having
// problems, so nothing gets deleted. Delete them by hand if the list in the log is right.
const MAX_DELETIONS_PER_RUN = 10;
const ACTIVE_DAYS = 30;
$dryRun = in_array('--dry-run', $argv ?? [], true);
$expect = null;
foreach ($argv ?? [] as $arg) {
	if (preg_match('/^--expect=(\d+)$/', $arg, $m)) {
		$expect = (int)$m[1];
	}
}
const LOG_FILE = __DIR__ . "/../../log/cleanup_chats.log";

function logLine(string $message): void {
	global $dryRun;
	$line = date(DateTime::ATOM) . ($dryRun ? ' [dry-run] ' : ' ') . $message . PHP_EOL;
	echo $line;
	if ($dryRun) {
		return;
	}
	if (!is_dir(dirname(LOG_FILE))) {
		@mkdir(dirname(LOG_FILE), 0775, true);
	}
	@file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);   // the output above is the record if this fails
}

/** Returns [HTTP status or 0 on network error, body]. */
function fetch(string $url): array {
	$context = stream_context_create(['http' => ['timeout' => 20, 'ignore_errors' => true]]);
	$body = @file_get_contents($url, false, $context);
	$headers = http_get_last_response_headers() ?? [];
	$status = 0;
	foreach ($headers as $header) {
		// After redirects there are several status lines; the last one counts
		if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) {
			$status = (int)$m[1];
		}
	}
	return [$body === false ? 0 : $status, (string)$body];
}

$gone = [];
$users = Database::query("SELECT `u_id`,`u_server`,`u_chat`,
		EXISTS (SELECT 1 FROM `logins` WHERE `l_u_id` = `u_id` AND `l_timestamp` > NOW() - INTERVAL " . ACTIVE_DAYS . " DAY) AS `active`
	FROM `userData` ORDER BY `u_id`");
while ($data = Database::fetch($users)) {
	$url = "https://server" . (int)$data['u_server'] . ".webkicks.de/" . rawurlencode($data['u_chat']);
	[$status, $body] = fetch($url);
	$reason = match (true) {
		$status === 404 => "404",
		$status === 200 && preg_match('/Chat gesperrt\./', $body) === 1 => "gesperrt",
		default => null,
	};
	if ($reason !== null && $data['active']) {
		logLine("übersprungen, $reason, aber Logins in den letzten " . ACTIVE_DAYS . " Tagen: $url (u_id {$data['u_id']})");
	} elseif ($reason !== null) {
		$gone[$data['u_id']] = "$url ($reason)";
	} elseif ($status !== 200) {
		logLine("übersprungen, Status $status: $url");
	}
}

$count = count($gone);
$abort = match (true) {
	$expect !== null && $count !== $expect => "$count Chats wären gelöscht worden, erwartet waren $expect (--expect)",
	$expect === null && !$dryRun && $count > MAX_DELETIONS_PER_RUN => "$count Chats wären gelöscht worden (Limit " . MAX_DELETIONS_PER_RUN . "); nach Prüfung mit --dry-run: --expect=$count",
	default => null,
};
if ($abort !== null) {
	logLine("ABGEBROCHEN, nichts gelöscht: $abort");
	foreach ($gone as $u_id => $reason) {
		logLine("  $reason (u_id $u_id)");
	}
	exit(1);
}

foreach ($gone as $u_id => $reason) {
	logLine(($dryRun ? "würde löschen: " : "gelöscht: ") . "$reason (u_id $u_id)");
	if (!$dryRun) {
		Accounts::delete((int)$u_id);
	}
}
if ($dryRun && $expect === null && $count > MAX_DELETIONS_PER_RUN) {
	logLine("Mehr als " . MAX_DELETIONS_PER_RUN . " Chats: ein normaler Lauf bricht ab. Wenn die Liste stimmt: php web/cron/cleanup_chats.php --expect=$count");
}
