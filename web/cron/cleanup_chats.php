<?php
ignore_user_abort(true);

require("../includes/functions.inc.php");
$users=dbquery("SELECT `u_id`,`u_server`,`u_chat` FROM `userData` ORDER BY `u_id`");
while ($data=dbarray($users)){
	$url = "https://server{$data['u_server']}.webkicks.de/{$data['u_chat']}";
	$chat=@file_get_contents($url);
	if (empty($chat) || !$chat || preg_match('/Chat gesperrt\./', $chat)){
		echo date(DateTime::ATOM) . ' ' . $url . PHP_EOL;
		file_put_contents('../../log/cleanup_chats.log', date(DateTime::ATOM) . ' ' . $url . PHP_EOL, FILE_APPEND | LOCK_EX);
		dbquery("DELETE FROM `userData` WHERE `u_id`={$data['u_id']}");
		dbquery("DELETE FROM `userLogins` WHERE `u_id`={$data['u_id']}");
		dbquery("DELETE FROM `userProfiles` WHERE `u_id`={$data['u_id']}");
		dbquery("UPDATE `logins` SET `l_cid`='' WHERE `l_u_id`={$data['u_id']}");
	}
}
