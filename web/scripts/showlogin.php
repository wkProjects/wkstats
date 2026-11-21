<?php
require_once("../includes/functions.inc.php");

// AJAX request: return the answer as an HTML fragment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	header("Content-Type: text/html; charset=utf-8");
	echo showLogin((string)($_POST['lid'] ?? ''));
	exit;
}
header("Content-Type: text/javascript");

function showLogin($lid){
	$result_special=dbquery("SELECT `s_logins` FROM `stats`");
	while ($data_special=dbarray($result_special)){
		$num=$num+$data_special['s_logins'];
	}
	if ($lid>$num){
		return "Soviele Logins haben wir doch noch gar nicht gezählt ;)";
	}
	$x=intval($lid);
	$result=dbquery("SELECT `l_user`,`l_u_id`,`l_cid`,`l_server`,`l_time`,`l_gast` FROM `logins` WHERE `l_id`=? AND `l_valid`=1", [$x]);
	if (dbrows($result)!=1){
		return "Dieser Login existiert nicht! Der User scheint sich gelöscht zu haben!";
	}
	$data=dbarray($result);
	$users=dbquery("SELECT `u_nick`,`u_banned` FROM `userData` WHERE `u_id`=?", [$data['l_u_id']]);
	$d=dbarray($users);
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

?>
function refresh_login(id){
	var submit=document.getElementById("submit");
	submit.disabled=true;
	submit.blur();
	submit.value="Bitte warten...";
	fetch("scripts/showlogin.php", {method: "POST", body: new URLSearchParams({lid: id})})
		.then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
		.then(show_login)
		.catch(function () { show_login("Fehler beim Laden, bitte versuche es nochmal."); });
}
function show_login(op){
	var submit=document.getElementById("submit");
	document.getElementById("loginid").innerHTML=op;
	submit.disabled=false;
	submit.value="Los!";
}
