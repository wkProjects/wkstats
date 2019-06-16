<?php
ignore_user_abort(true);
require("../includes/functions.inc.php");


$i=0;
$users=dbquery("SELECT `u_id`,`u_banner` FROM `userProfiles` WHERE `u_banner`!='' ORDER BY `u_id`");
while ($data=dbarray($users)){
	$banner=@checkbanner($data['u_banner']);
	if ($banner!="ok"){
		$clean=dbquery("UPDATE `userProfiles` SET `u_banner`='' WHERE `u_id`={$data['u_id']}");
		if (!$clean){
			die("Fehler");
		}
		$i++;
	}
}
echo "$i Eintr&auml;ge bearbeitet.";
?>
