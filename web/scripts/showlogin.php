<?php
header("Content-Type: text/javascript");
require_once("../includes/functions.inc.php");
sajax_init();
sajax_export("showLogin");
sajax_handle_client_request();
$sajax_request_type = "POST";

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
	return "Der $x. Login erfolgte im Chat {$data['l_cid']} auf Server{$data['l_server']}, und zwar am ".date("d. F Y", $data['l_time'])." um ".date("H:i", $data['l_time'])." Uhr. Der User hieß {$data['l_user']} und war ein $mode!";
}

sajax_show_javascript();
?>
function refresh_login(id){
	x_showLogin(id,show_login);
	$("submit").disable();
	$("submit").blur();
	$("submit").setValue("Bitte warten...");
}
function show_login(op){
	$("loginid").innerHTML=op;
	$("submit").enable();
	$("submit").setValue("Los!");
}
