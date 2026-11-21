<?php
use WkStats\Database;

require_once __DIR__ . '/../bootstrap.php';
$id=(string)($_GET['u'] ?? ''); #NICK%SERVER%CHAT
$result=Database::query("SELECT `u_id` FROM `userData` WHERE MD5(CONCAT_WS('%',u_nick,u_server,u_chat)) = ?", [$id]);
if (Database::rows($result)!=1){
    die("document.write('Ungültiger Chat!');");
}
$data=Database::fetch($result);
$id=$data['u_id'];
$today=($_GET['today'] ?? '')==="today";
$mode=(string)($_GET['mode'] ?? '');
if ($mode=="all" || $mode==""){
	if ($today){
		$result=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$id]);
	}else{
		$result=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$id]);
	}
}elseif($mode=="reg"){
	if ($today){
		$result=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$id]);
	}else{
		$result=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0", [$id]);
	}
}elseif($mode=="guest"){
	if ($today){
		$result=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$id]);
	}else{
		$result=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1", [$id]);
	}
}
$data=Database::fetch($result);
$logins=$data['anzahl'];
echo "document.write('$logins');";
?>
