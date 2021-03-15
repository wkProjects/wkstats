<?php
require_once("includes/functions.inc.php");

if (session_status() == PHP_SESSION_NONE) {
  session_set_cookie_params(0, "/", $_ENV['DOMAIN'], true, true);
  session_start();
}

$username=dbescape($_POST['nickname']);
$passwort=$_POST['password'];
$hostname = $_SERVER['HTTP_HOST'];
$path = dirname($_SERVER['PHP_SELF']);
$result_user=dbquery("SELECT * FROM `userData` WHERE `u_nick`='".dbescape($username)."' LIMIT 1");
$data = dbarray($result_user);
//Existiert der User?
if (dbrows($result_user)!=1){
	$error="Dieser Username existiert nicht!";
//Stimmt sein Passwort?
}elseif(!password_verify($passwort,$data['u_pass'])){
	$error="Das Passwort ist falsch!";
}elseif($data['u_banned']==1){
	$error="Du bist gebannt!";
}
if (empty($error) /* || $_COOKIE['wk_super_admin'] === "shown cave kitchen between" */){
	$_SESSION['angemeldet']=true;
	$_SESSION['u_id']=$data['u_id'];
	$_SESSION['u_nick']=$data['u_nick'];
	$_SESSION['u_admin']=$data['u_admin'];
	$_SESSION['u_server']=$data['u_server'];
	$_SESSION['u_chat']=$data['u_chat'];

	if (password_needs_rehash($data['u_pass'], PASSWORD_ARGON2ID, ARGON_PARAMS)) {
		dbquery("UPDATE `userData` SET `u_pass` = '".dbescape(cryptpw($passwort))."' WHERE `u_id` = '".dbescape($data['u_id'])."'");
	}

	redirect(URL);
}else{
	require("_header.inc.php");
	echo "<div id='content'>
	<div class='post'>
		<div class='post_head'></div>
		<div class='post_content'>
            <div class='error'>
                <h3>Fehler!</h3>
                <p>$error</p>
            </div>
        </div>
        <div class='post_foot'></div>
    </div>
</div>";
	require("_sidebar.inc.php");
	require("_footer.inc.php");
}
?>
