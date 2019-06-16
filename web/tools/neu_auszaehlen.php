<?php
require("../includes/functions.inc.php");
$start=(is_numeric($_GET['start']))?$_GET['start']:0;
$entries_per_run=50000;
$next=$start+$entries_per_run;
if ($start==0){
    $trunc=dbquery("TRUNCATE TABLE `statsMonth`");
	$update=dbquery("UPDATE `userLogins` SET `u_logins`=0,`u_rlogins`=0,`u_glogins`=0,`u_tlogins`=0,`u_trlogins`=0,`u_tglogins`=0");
	$stats=dbquery("UPDATE `stats` SET `s_logins`=0,`s_rlogins`=0,`s_glogins`=0,`s_chats`=0,`s_trlogins`=0,`s_tglogins`=0,`s_tlogins`=0");
}
$hnm=date("H");
$mnm=date("i");
$snm=date("s");
$zeitheute=$hnm*60*60+$mnm*60+$snm;
$heute=time()-$zeitheute;
$logins=dbquery("SELECT `l_u_id`,`l_gast`,`l_server`,`l_time` FROM `logins` WHERE `l_valid`=1 LIMIT $start,$entries_per_run");
while ($data=dbarray($logins)){
	if($data['l_gast']==1){
		$update1=dbquery("UPDATE `userLogins` SET `u_glogins`=`u_glogins`+1, `u_logins`=`u_logins`+1 WHERE `u_id`='".$data['l_u_id']."'") or die ("Fehler beim Schreiben 1");
		$update2=dbquery("UPDATE `stats` SET `s_glogins`=`s_glogins`+1, `s_logins`=`s_logins`+1 WHERE `s_server`='".$data['l_server']."'") or die ("Fehler beim Schreiben 2");
		if ($data['l_time']>=$heute){
			$update3=dbquery("UPDATE `userLogins` SET `u_tglogins`=`u_tglogins`+1,`u_tlogins`=`u_tlogins`+1 WHERE `u_id`='".$data['l_u_id']."'") or die ("Fehler beim Schreiben 3");
			$update4=dbquery("UPDATE `stats` SET `s_tglogins`=`s_tglogins`+1,`s_tlogins`=`s_tlogins`+1 WHERE `s_server`='".$data['l_server']."'") or die ("Fehler beim Schreiben 3");
        }
	}else{
		$update1=dbquery("UPDATE `userLogins` SET `u_rlogins`=`u_rlogins`+1, `u_logins`=`u_logins`+1 WHERE `u_id`='".$data['l_u_id']."'") or die ("Fehler beim Schreiben 1");
		$update2=dbquery("UPDATE `stats` SET `s_rlogins`=`s_rlogins`+1, `s_logins`=`s_logins`+1 WHERE `s_server`='".$data['l_server']."'") or die ("Fehler beim Schreiben 2");
		if ($data['l_time']>=$heute){
			$update3=dbquery("UPDATE `userLogins` SET `u_trlogins`=`u_trlogins`+1,`u_tlogins`=`u_tlogins`+1 WHERE `u_id`='".$data['l_u_id']."'") or die ("Fehler beim Schreiben 3");
			$update4=dbquery("UPDATE `stats` SET `s_trlogins`=`s_trlogins`+1,`s_tlogins`=`s_tlogins`+1 WHERE `s_server`='".$data['l_server']."'") or die ("Fehler beim Schreiben 3");
        }
	}
	dbquery("INSERT INTO `statsMonth` (`day`,`logins`) VALUES ('".strftime("%Y_%m_%d",$data['l_time'])."',1) ON DUPLICATE KEY UPDATE `logins`=`logins`+1");
}
if (dbrows($logins)){
	echo "<script language='JavaScript' type='text/javascript'>window.location.href='".URL."tools/neu_auszaehlen.php?start=$next';</script>";
}else{
	$chats=dbquery("SELECT count(`u_id`) AS `chats`,`u_server` FROM `userData` GROUP BY `u_server`");
	while ($data=dbarray($chats)){
		$stats=dbquery("UPDATE `stats` SET `s_chats`={$data['chats']} WHERE `s_server`={$data['u_server']}");
	}
}
?>
