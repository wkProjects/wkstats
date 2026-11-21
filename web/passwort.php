<?php
// Password reset in two steps:
//  1. /passwort            – request a link by nickname or e-mail address
//  2. /passwort/<token>    – set a new password via the link from the mail
// Only the SHA-256 hash of the token is stored; the link is valid for one hour and works once.
require("_header.inc.php");

const RESET_VALIDITY = 60 * 60;      // link valid for 1 hour
const RESET_RESEND_AFTER = 10 * 60;  // no new mail while a link is younger than 10 minutes

// Links in mails must not depend on the Host / X-Forwarded-Host header of the request.
// COOLIFY_URL is set by Coolify (a container variable, so getenv() first); with several domains it is a comma-separated list.
$coolifyUrl = trim(explode(",", (string)(getenv('COOLIFY_URL') ?: ($_ENV['COOLIFY_URL'] ?? ($_SERVER['COOLIFY_URL'] ?? ''))))[0]);
$siteUrl = rtrim($coolifyUrl !== '' ? $coolifyUrl : URL, "/") . "/";

$token = (string)($_GET['token'] ?? '');
if ($token !== '' && !preg_match('/^[0-9a-f]{64}$/', $token)) {
	$token = '';
}
$notice = "";
$showForm = $token === '' ? "request" : "reset";

/** Account for a valid, unexpired token, or null. */
function findResetAccount(string $token): ?array {
	$result = dbquery("SELECT `u_id`,`u_nick` FROM `userData` WHERE `u_reset_hash`=? AND `u_reset_expires`>=? LIMIT 1", [hash('sha256', $token), time()]);
	$data = dbarray($result);
	return $data ?: null;
}

if ($showForm === "request" && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$input = trim((string)($_POST['login'] ?? ''));
	if ($input === '') {
		$notice = "<p class='error_text'>Bitte gib deinen Nickname oder deine E-Mail-Adresse ein.</p>";
	} else {
		if (str_contains($input, '@')) {
			$accounts = dbquery("SELECT `u_id`,`u_nick`,`u_mail`,`u_reset_expires` FROM `userData` WHERE `u_mail`!='' AND `u_mail`=?", [$input]);
		} else {
			$accounts = dbquery("SELECT `u_id`,`u_nick`,`u_mail`,`u_reset_expires` FROM `userData` WHERE `u_nick`=? AND `u_mail`!=''", [$input]);
		}
		while ($account = dbarray($accounts)) {
			// A link was sent less than RESET_RESEND_AFTER ago: don't send another one
			if ($account['u_reset_expires'] !== null && (int)$account['u_reset_expires'] - RESET_VALIDITY + RESET_RESEND_AFTER > time()) {
				continue;
			}
			$newToken = bin2hex(random_bytes(32));
			dbquery("UPDATE `userData` SET `u_reset_hash`=?, `u_reset_expires`=? WHERE `u_id`=?", [hash('sha256', $newToken), time() + RESET_VALIDITY, $account['u_id']]);
			$text = "Hallo {$account['u_nick']},\n\n"
				. "für deinen Account auf {$siteUrl} wurde ein neues Passwort angefordert.\n"
				. "Über diesen Link kannst du innerhalb der nächsten Stunde ein neues Passwort festlegen:\n\n"
				. $siteUrl . "passwort/" . $newToken . "\n\n"
				. "Der Link funktioniert nur einmal. Wenn du kein neues Passwort angefordert hast, kannst du diese Mail ignorieren – dein bisheriges Passwort bleibt gültig.";
			try {
				sendMail($account['u_mail'], "Neues Passwort für wkstats.de", $text);
			} catch (Throwable $e) {
				error_log("Password reset mail for u_id {$account['u_id']} failed: " . $e->getMessage());
			}
		}
		// Same answer in every case, so nobody can find out which nicknames or addresses exist
		$notice = "<p class='ok_text'>Falls ein Account mit hinterlegter E-Mail-Adresse existiert, haben wir dir einen Link zum Festlegen eines neuen Passworts geschickt. Er ist eine Stunde gültig.</p>";
		$showForm = "done";
	}
}

if ($showForm === "reset") {
	$account = findResetAccount($token);
	if ($account === null) {
		$notice = "<p class='error_text'>Dieser Link ist ungültig oder abgelaufen. Bitte <a href=\"/passwort\">fordere einen neuen an</a>.</p>";
		$showForm = "done";
	} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$pass1 = (string)($_POST['passwort1'] ?? '');
		$pass2 = (string)($_POST['passwort2'] ?? '');
		if ($pass1 === '') {
			$notice = "<p class='error_text'>Bitte gib ein neues Passwort ein.</p>";
		} elseif ($pass1 !== $pass2) {
			$notice = "<p class='error_text'>Die beiden Passwörter sind nicht identisch!</p>";
		} else {
			// The token condition makes sure the link can only be used once, even with two parallel submits
			$updated = dbquery("UPDATE `userData` SET `u_pass`=?, `u_reset_hash`=NULL, `u_reset_expires`=NULL WHERE `u_id`=? AND `u_reset_hash`=?", [cryptpw($pass1), $account['u_id'], hash('sha256', $token)]);
			if ($updated && $updated->rowCount() === 1) {
				$notice = "<p class='ok_text'>Dein neues Passwort ist gespeichert. Du kannst dich jetzt damit einloggen.</p>";
			} else {
				$notice = "<p class='error_text'>Dieser Link ist ungültig oder abgelaufen. Bitte <a href=\"/passwort\">fordere einen neuen an</a>.</p>";
			}
			$showForm = "done";
		}
	}
}
?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Passwort vergessen</h3>
			<?=$notice;?>
<?php if ($showForm === "request"): ?>
			<form method="post" action="/passwort">
				<p>Wenn du dein Passwort vergessen hast, schicken wir dir einen Link, mit dem du ein neues festlegen kannst. Gib dazu deinen Nickname <em>oder</em> deine E-Mail-Adresse ein.</p>
				<br />
				<p><strong>Um diese Funktion nutzen zu können, müsst ihr eine E-Mail-Adresse für euren Account hinterlegt haben.</strong></p>
				<br />
				<table cellpadding="1" cellspacing="3" id="ucp">
					<tr class="hover_tab">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="login">Nickname oder E-Mail:</label></td>
						<td width="150px;" valign="top"><input type="text" name="login" value="" id="login" maxlength="100" /></td>
					</tr>
				</table>
				<p class="center_text"><button type="submit" name="ok"><img src="style/images/check.png" alt=""/>&nbsp;Link zusenden</button></p>
			</form>
<?php elseif ($showForm === "reset"): ?>
			<form method="post" action="/passwort/<?=$token;?>">
				<p>Hallo <?=e($account['u_nick']);?>, lege hier dein neues Passwort fest.</p>
				<br />
				<table cellpadding="1" cellspacing="3" id="ucp">
					<tr class="hover_tab">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="passwort1">Neues Passwort:</label></td>
						<td width="150px;" valign="top"><input type="password" name="passwort1" value="" id="passwort1" autocomplete="new-password" /></td>
					</tr>
					<tr class="hover_tab">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="passwort2">Wiederholen:</label></td>
						<td width="150px;" valign="top"><input type="password" name="passwort2" value="" id="passwort2" autocomplete="new-password" /></td>
					</tr>
				</table>
				<p class="center_text"><button type="submit" name="ok"><img src="style/images/check.png" alt=""/>&nbsp;Passwort speichern</button></p>
			</form>
<?php endif; ?>
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
