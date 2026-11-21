<?php
use WkStats\Database;
use WkStats\Password;
use WkStats\Session;
use WkStats\Url;

require_once __DIR__ . '/../bootstrap.php';

Session::start(false);

// After LOGIN_MAX_FAILURES wrong passwords the account is locked for LOGIN_LOCK_SECONDS.
// Per account, because behind the proxy there is no reliable client IP.
const LOGIN_MAX_FAILURES = 5;
const LOGIN_LOCK_SECONDS = 15 * 60;
// Argon2id hash of a random, unknown password with the same parameters as Password::ARGON_PARAMS. Checked for
// unknown nicknames and locked accounts, so every attempt takes the same time.
const LOGIN_DUMMY_HASH = '$argon2id$v=19$m=16384,t=6,p=4$L1l2MUZwMWRKdFVid0Q5Zw$Z7ZTWua1B96St5P7ECqLdtgQokuebH2THO/IQRVYmtw';
// One message for unknown nickname, wrong password and lock, so nobody can find out which nicknames exist
const LOGIN_ERROR = "Nickname oder Passwort ist falsch. Nach mehreren Fehlversuchen ist der Login für 15 Minuten gesperrt.";

$username=(string)($_POST['nickname'] ?? '');
$passwort=(string)($_POST['password'] ?? '');
$result_user=Database::query("SELECT * FROM `userData` WHERE `u_nick`=? LIMIT 1", [$username]);
$data = Database::rows($result_user)==1 ? Database::fetch($result_user) : null;

if ($data === null){
	password_verify($passwort, LOGIN_DUMMY_HASH);
	$error=LOGIN_ERROR;
}elseif((int)$data['u_login_locked_until'] > time()){
	// Locked: the password is not checked at all (no guessing during the lock), but the time is the same
	password_verify($passwort, LOGIN_DUMMY_HASH);
	$error=LOGIN_ERROR;
}elseif(!password_verify($passwort,$data['u_pass'])){
	$failures=(int)$data['u_login_failures']+1;
	if ($failures >= LOGIN_MAX_FAILURES){
		Database::query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=? WHERE `u_id`=?", [time()+LOGIN_LOCK_SECONDS, $data['u_id']]);
	}else{
		Database::query("UPDATE `userData` SET `u_login_failures`=? WHERE `u_id`=?", [$failures, $data['u_id']]);
	}
	$error=LOGIN_ERROR;
}elseif($data['u_banned']==1){
	// Only shown with the correct password, so it reveals nothing to someone guessing
	$error="Du bist gebannt!";
}
if (empty($error)){
	// New session ID on login, so a session ID planted before login (session fixation) becomes useless
	session_regenerate_id(true);
	Session::deleteLegacyCookie();
	$_SESSION['angemeldet']=true;
	$_SESSION['u_id']=$data['u_id'];
	$_SESSION['u_nick']=$data['u_nick'];
	$_SESSION['u_server']=$data['u_server'];
	$_SESSION['u_chat']=$data['u_chat'];
	$_SESSION['u_lastnews'] = $data['u_lastnews'];

	if ((int)$data['u_login_failures'] > 0 || $data['u_login_locked_until'] !== null){
		Database::query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=NULL WHERE `u_id`=?", [$data['u_id']]);
	}

	if (Password::needsRehash($data['u_pass'])) {
		Database::query("UPDATE `userData` SET `u_pass` = ? WHERE `u_id` = ?", [Password::hash($passwort), $data['u_id']]);
	}

	Url::redirect(URL);
}else{
	require("_header.inc.php");
	echo "<div id='content'>
	<div class='post'>
		<div class='post_head'></div>
		<div class='post_content'>
            <div class='error'>
                <h3>Fehler!</h3>
                <p>".e($error)."</p>
            </div>
        </div>
        <div class='post_foot'></div>
    </div>
</div>";
	require("_sidebar.inc.php");
	require("_footer.inc.php");
}
?>
