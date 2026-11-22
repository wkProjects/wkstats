<?php
use WkStats\Cron;
use WkStats\Database;
use WkStats\Mail;
use WkStats\Url;

// Processes the password reset requests queued by /passwort (src/Controller/PasswordController.php): looks up the account,
// creates a one-time token (only its SHA-256 hash is stored) and mails the link.
// Run it every minute.
ignore_user_abort(true);

require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();

const RESET_VALIDITY = 60 * 60;      // link valid for 1 hour
const RESET_RESEND_AFTER = 10 * 60;  // no new mail while a link is younger than 10 minutes
const BATCH_SIZE = 100;              // requests per run, so a flood can't make one run endless

$siteUrl = Url::site();
if ($siteUrl === null) {
	error_log("password_resets: neither COOLIFY_URL nor DDEV_PRIMARY_URL is set, no reset mails sent");
	exit(1);
}

$requests = Database::all("SELECT `r_id`,`r_login` FROM `resetRequests` ORDER BY `r_id` LIMIT " . BATCH_SIZE);
$done = [];
foreach ($requests as $request) {
	// Remove first: a request that fails is not retried forever (the user can simply ask again)
	Database::query("DELETE FROM `resetRequests` WHERE `r_id`=?", [$request['r_id']]);

	$login = trim($request['r_login']);
	$key = mb_strtolower($login);
	if ($login === '' || isset($done[$key])) {
		continue;   // same nickname/address requested several times in this batch
	}
	$done[$key] = true;

	$column = str_contains($login, '@') ? 'u_mail' : 'u_nick';
	$accounts = Database::all("SELECT `u_id`,`u_nick`,`u_mail`,`u_reset_expires` FROM `userData` WHERE `$column`=? AND `u_mail`!=''", [$login]);
	foreach ($accounts as $account) {
		// A link was sent less than RESET_RESEND_AFTER ago: don't send another one
		if ($account['u_reset_expires'] !== null && $account['u_reset_expires'] - RESET_VALIDITY + RESET_RESEND_AFTER > time()) {
			continue;
		}
		$token = bin2hex(random_bytes(32));
		Database::query("UPDATE `userData` SET `u_reset_hash`=?, `u_reset_expires`=? WHERE `u_id`=?", [hash('sha256', $token), time() + RESET_VALIDITY, $account['u_id']]);
		$text = "Hallo {$account['u_nick']},\n\n"
			. "für deinen Account auf {$siteUrl} wurde ein neues Passwort angefordert.\n"
			. "Über diesen Link kannst du innerhalb der nächsten Stunde ein neues Passwort festlegen:\n\n"
			. $siteUrl . "passwort/" . $token . "\n\n"
			. "Der Link funktioniert nur einmal. Wenn du kein neues Passwort angefordert hast, kannst du diese Mail ignorieren – dein bisheriges Passwort bleibt gültig.";
		try {
			Mail::send($account['u_mail'], "Neues Passwort für wkstats.de", $text);
		} catch (Throwable $e) {
			error_log("password_resets: mail for u_id {$account['u_id']} failed: " . $e->getMessage());
		}
	}
}
