<?php
use WkStats\Cron;
use WkStats\Database;

// Deletes chats that no longer exist on Webkicks (HTTP 404) or are blocked ("Chat gesperrt.").
// Network errors, timeouts and any other status are skipped, never treated as "chat gone".
ignore_user_abort(true);

require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();

// Safety net: if more chats look gone than this in one run, Webkicks is probably having
// problems, so nothing gets deleted. Delete them by hand if the list in the log is right.
const MAX_DELETIONS_PER_RUN = 10;
const LOG_FILE = __DIR__ . "/../../log/cleanup_chats.log";

function logLine(string $message): void {
	$line = date(DateTime::ATOM) . ' ' . $message . PHP_EOL;
	echo $line;
	file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

/** Returns [HTTP status or 0 on network error, body]. */
function fetch(string $url): array {
	$context = stream_context_create(['http' => ['timeout' => 20, 'ignore_errors' => true]]);
	$body = @file_get_contents($url, false, $context);
	$headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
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
$users = Database::query("SELECT `u_id`,`u_server`,`u_chat` FROM `userData` ORDER BY `u_id`");
while ($data = Database::fetch($users)) {
	$url = "https://server" . (int)$data['u_server'] . ".webkicks.de/" . rawurlencode($data['u_chat']);
	[$status, $body] = fetch($url);
	if ($status === 404) {
		$gone[$data['u_id']] = "$url (404)";
	} elseif ($status === 200 && preg_match('/Chat gesperrt\./', $body)) {
		$gone[$data['u_id']] = "$url (gesperrt)";
	} elseif ($status !== 200) {
		logLine("übersprungen, Status $status: $url");
	}
}

if (count($gone) > MAX_DELETIONS_PER_RUN) {
	logLine("ABGEBROCHEN: " . count($gone) . " Chats wären gelöscht worden (Limit " . MAX_DELETIONS_PER_RUN . "), nichts gelöscht:");
	foreach ($gone as $reason) {
		logLine("  " . $reason);
	}
	exit(1);
}

foreach ($gone as $u_id => $reason) {
	logLine("gelöscht: " . $reason);
	Database::query("DELETE FROM `userData` WHERE `u_id`=?", [$u_id]);
	Database::query("UPDATE `logins` SET `l_cid`='' WHERE `l_u_id`=?", [$u_id]);
}
