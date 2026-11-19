<?php
require("includes/functions.inc.php");
$id=(string)($_GET['u'] ?? ''); #NICK%SERVER%CHAT
$result=dbquery("SELECT `u_id` FROM `userData` WHERE MD5(CONCAT_WS('%',u_nick,u_server,u_chat)) = ?", [$id]);
if (dbrows($result)!=1){
    die("document.write('Ungültiger Chat!');");
}
$data=dbarray($result);
$id=$data['u_id'];
$today=($_GET['today']=="today")?true:false;
$mode=$_GET['mode'];
if ($mode=="all" || $mode==""){
	if ($today){
		$result=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$id]);
	}else{
		$result=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$id]);
	}
}elseif($mode=="reg"){
	if ($today){
		$result=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$id]);
	}else{
		$result=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0", [$id]);
	}
}elseif($mode=="guest"){
	if ($today){
		$result=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$id]);
	}else{
		$result=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1", [$id]);
	}
}
$data=dbarray($result);
$logins=$data['anzahl'];
echo "document.write('$logins');";
?>
