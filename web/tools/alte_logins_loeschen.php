<?php
require("../includes/functions.inc.php");
$start=(is_numeric($_GET['start']))?$_GET['start']:0;
$entries_per_run=20;
$next=$start+$entries_per_run;
$logins=dbquery("SELECT `u_id`,`u_time` FROM `userData` LIMIT $start,$entries_per_run");
while ($data=dbarray($logins)){
	$update=dbquery("DELETE FROM `logins` WHERE (`l_u_id`=".$data['u_id']." AND `l_time`<{$data['u_time']}) OR `l_u_id`=0") or die ("Fehler beim Schreiben!");
	$i++;
}

if (dbrows($logins)){
	echo "<script language='JavaScript' type='text/javascript'>window.location.href='".URL."tools/alte_logins_loeschen.php?start=$next';</script>";
}else{
	echo "Fertig!";
}
?>
