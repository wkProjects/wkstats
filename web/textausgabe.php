<?php
require("includes/functions.inc.php");
$id=dbescape($_GET['u']); #NICK%SERVER%CHAT
$result=dbquery("SELECT `u_id` FROM `userData` WHERE MD5(CONCAT_WS('%',u_nick,u_server,u_chat)) = '$id'");
if (dbrows($result)!=1){
    die("document.write('Ung&uuml;ltiger Chat!');");
}
$data=dbarray($result);
$id=$data['u_id'];
$today=($_GET['today']=="today")?true:false;
$mode=$_GET['mode'];
if ($mode=="all" || $mode==""){
	if ($today){
		$result=dbquery("SELECT `u_tlogins` AS `anzahl` FROM `userLogins` WHERE `u_id`=$id");
	}else{
		$result=dbquery("SELECT `u_logins` AS `anzahl` FROM `userLogins` WHERE `u_id`=$id");
	}
}elseif($mode=="reg"){
	if ($today){
		$result=dbquery("SELECT `u_trlogins` AS `anzahl` FROM `userLogins` WHERE `u_id`=$id");
	}else{
		$result=dbquery("SELECT `u_rlogins` AS `anzahl` FROM `userLogins` WHERE `u_id`=$id");
	}
}elseif($mode=="guest"){
	if ($today){
		$result=dbquery("SELECT `u_tglogins` AS `anzahl` FROM `userLogins` WHERE `u_id`=$id");
	}else{
		$result=dbquery("SELECT `u_glogins` AS `anzahl` FROM `userLogins` WHERE `u_id`=$id");
	}
}
$data=dbarray($result);
$logins=$data['anzahl'];
echo "document.write('$logins');";    
?>
