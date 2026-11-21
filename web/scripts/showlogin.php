<?php
use WkStats\Database;

require_once __DIR__ . '/../../bootstrap.php';

// AJAX request: return the answer as an HTML fragment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	header("Content-Type: text/html; charset=utf-8");
	echo showLogin((string)($_POST['lid'] ?? ''));
	exit;
}
http_response_code(405);
exit;

function showLogin($lid){
	$result_special=Database::query("SELECT `s_logins` FROM `stats`");
	while ($data_special=Database::fetch($result_special)){
		$num=$num+$data_special['s_logins'];
	}
	if ($lid>$num){
		return "Soviele Logins haben wir doch noch gar nicht gezählt ;)";
	}
	$x=intval($lid);
	$result=Database::query("SELECT `l_user`,`l_u_id`,`l_cid`,`l_server`,`l_time`,`l_gast` FROM `logins` WHERE `l_id`=? AND `l_valid`=1", [$x]);
	if (Database::rows($result)!=1){
		return "Dieser Login existiert nicht! Der User scheint sich gelöscht zu haben!";
	}
	$data=Database::fetch($result);
	$users=Database::query("SELECT `u_nick`,`u_banned` FROM `userData` WHERE `u_id`=?", [$data['l_u_id']]);
	$d=Database::fetch($users);
	$nick=$d['u_nick'];
	$banned=$d['u_banned'];
	if ($banned==1){
		return "Dieser Login existiert nicht! Der User scheint sich gelöscht zu haben!";
	}
	$mode=($data['l_gast']==1)?"Gast":"Registrierter";
	$cid=htmlspecialchars($data['l_cid']);
	$server=(int)$data['l_server'];
	$user=htmlspecialchars($data['l_user']);
	return "Der $x. Login erfolgte im Chat $cid auf Server$server, und zwar am ".date("d. F Y", $data['l_time'])." um ".date("H:i", $data['l_time'])." Uhr. Der User hieß $user und war ein $mode!";
}

