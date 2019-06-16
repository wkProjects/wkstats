<?php
ignore_user_abort(true);

require("../includes/functions.inc.php");
$i=0;
$users=dbquery("SELECT `u_id`,`u_page` FROM `userProfiles` WHERE `u_page`!='' ORDER BY `u_id`");
while ($data=dbarray($users)){
	$chat=@file_get_contents($data['u_page']);
	if (empty($chat) || !$chat){
		$clean=dbquery("UPDATE `userProfiles` SET `u_page`='' WHERE `u_id`={$data['u_id']}");
		if (!$clean){
			die("Fehler");
		}
		$i++;
	}
}
echo "$i Eintr&auml;ge bearbeitet.";
?>
