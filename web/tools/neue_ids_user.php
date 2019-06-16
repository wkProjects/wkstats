<?php
require("../includes/functions.inc.php");
$start=(is_numeric($_GET['start']))?$_GET['start']:0;
$entries_per_run=10;
$i=$start+1;
$next=$start+$entries_per_run;
$logins=dbquery("SELECT `u_id` FROM `userData` LIMIT $start,$entries_per_run");
while ($data=dbarray($logins)){
	$update=dbquery("UPDATE `userData` SET `u_id`=$i WHERE `u_id`=".$data['u_id']."") or die ("Fehler beim Schreiben!");
	$update2=dbquery("UPDATE `logins` SET `l_u_id`=$i WHERE `l_u_id`=".$data['u_id']."") or die ("Fehler beim Schreiben 2!");
	$update3=dbquery("UPDATE `cotd` SET `c_u_id`=$i WHERE `c_u_id`=".$data['u_id']."") or die ("Fehler beim Schreiben 3!");
	$update4=dbquery("UPDATE `userLogins` SET `u_id`=$i WHERE `u_id`=".$data['u_id']."") or die ("Fehler beim Schreiben 4!");
	$update5=dbquery("UPDATE `userProfiles` SET `u_id`=$i WHERE `u_id`=".$data['u_id']."") or die ("Fehler beim Schreiben 5!");
	$i++;
}

if (dbrows($logins)==$entries_per_run){
	echo "<script language='JavaScript' type='text/javascript'>window.location.href='".URL."tools/neue_ids_user.php?start=$next';</script>";
}else{
	$update1=dbquery("ALTER TABLE `userData` AUTO_INCREMENT=$i");
	$update1=dbquery("ALTER TABLE `userLogins` AUTO_INCREMENT=$i");
	$update1=dbquery("ALTER TABLE `userProfiles` AUTO_INCREMENT=$i");
	echo "Fertig!";
}
?>
