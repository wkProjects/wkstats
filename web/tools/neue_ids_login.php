<?php
require("../includes/functions.inc.php");
$start=(is_numeric($_GET['start']))?$_GET['start']:0;
$entries_per_run=20000;
$i=$start+1;
$next=$start+$entries_per_run;
$logins=dbquery("SELECT `l_id` FROM `logins` LIMIT $start,$entries_per_run");
while ($data=dbarray($logins)){
	$update=dbquery("UPDATE `logins` SET `l_id`=$i WHERE `l_id`=".$data['l_id']."") or die ("Fehler beim Schreiben!");
	$i++;
}

if (dbrows($logins)==$entries_per_run){
	echo "<script language='JavaScript' type='text/javascript'>window.location.href='".URL."tools/neue_ids_login.php?start=$next';</script>";
}else{
	$update1=dbquery("ALTER TABLE `logins` AUTO_INCREMENT=$i");
	echo "Fertig!";
}
?>
