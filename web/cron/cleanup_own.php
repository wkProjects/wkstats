<?php
ignore_user_abort(true);

require(__DIR__ . "/../includes/functions.inc.php");
requireCronAccess();
$i=0;
$users=dbquery("SELECT `u_id`,`u_page` FROM `userData` WHERE `u_page`!='' ORDER BY `u_id`");
while ($data=dbarray($users)){
	$page=safeUrl($data['u_page']);
	$chat=($page==='') ? false : @file_get_contents($page);
	if (empty($chat) || !$chat){
		$clean=dbquery("UPDATE `userData` SET `u_page`='' WHERE `u_id`=?", [$data['u_id']]);
		if (!$clean){
			die("Fehler");
		}
		$i++;
	}
}
echo "$i Einträge bearbeitet.";
?>
