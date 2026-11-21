<?php
use WkStats\Database;
use WkStats\Password;

// Password reset in two steps:
//  1. /passwort            – request a link by nickname or e-mail address. The request only goes into
//                            the `resetRequests` queue; cron/password_resets.php looks up the account and
//                            sends the mail. So the page does the same work whether an account exists or not.
//  2. /passwort/<token>    – set a new password via the link from the mail
// Only the SHA-256 hash of the token is stored; the link is valid for one hour and works once.
require("_header.inc.php");

$token = (string)($_GET['token'] ?? '');
if ($token !== '' && !preg_match('/^[0-9a-f]{64}$/', $token)) {
	$token = '';
}
$notice = "";
$showForm = $token === '' ? "request" : "reset";

/** Account for a valid, unexpired token, or null. */
function findResetAccount(string $token): ?array {
	$result = Database::query("SELECT `u_id`,`u_nick` FROM `userData` WHERE `u_reset_hash`=? AND `u_reset_expires`>=? LIMIT 1", [hash('sha256', $token), time()]);
	$data = Database::fetch($result);
	return $data ?: null;
}

if ($showForm === "request" && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$input = trim((string)($_POST['login'] ?? ''));
	if ($input === '') {
		$notice = "<p class='error_text'>Bitte gib deinen Nickname oder deine E-Mail-Adresse ein.</p>";
	} else {
		// Always exactly one INSERT, whether an account exists or not (no timing differences)
		if (!Database::query("INSERT INTO `resetRequests` (`r_login`,`r_time`) VALUES (?,?)", [mb_substr($input, 0, 100), time()])) {
			error_log("Could not queue password reset request");
		}
		// Same answer in every case, so nobody can find out which nicknames or addresses exist
		$notice = "<p class='ok_text'>Falls ein Account mit hinterlegter E-Mail-Adresse existiert, schicken wir dir in den nächsten Minuten einen Link zum Festlegen eines neuen Passworts. Er ist eine Stunde gültig.</p>";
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
		if (mb_strlen($pass1) < Password::MIN_LENGTH) {
			$notice = "<p class='error_text'>Das neue Passwort muss mindestens " . Password::MIN_LENGTH . " Zeichen lang sein.</p>";
		} elseif ($pass1 !== $pass2) {
			$notice = "<p class='error_text'>Die beiden Passwörter sind nicht identisch!</p>";
		} else {
			// The token condition makes sure the link can only be used once, even with two parallel submits
			$updated = Database::query("UPDATE `userData` SET `u_pass`=?, `u_reset_hash`=NULL, `u_reset_expires`=NULL, `u_login_failures`=0, `u_login_locked_until`=NULL WHERE `u_id`=? AND `u_reset_hash`=?", [Password::hash($pass1), $account['u_id'], hash('sha256', $token)]);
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
						<td width="150px;" valign="top"><input type="password" name="passwort1" value="" id="passwort1" minlength="<?=Password::MIN_LENGTH?>" autocomplete="new-password" /></td>
					</tr>
					<tr class="hover_tab">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="passwort2">Wiederholen:</label></td>
						<td width="150px;" valign="top"><input type="password" name="passwort2" value="" id="passwort2" minlength="<?=Password::MIN_LENGTH?>" autocomplete="new-password" /></td>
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
