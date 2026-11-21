<?php
$cotw=dbarray(dbquery("SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1"))['c_u_id'];
$result_cotw1=dbquery("SELECT `u_nick`,`u_server`,`u_chat` FROM `userData` WHERE `u_id`=?", [$cotw]);
$result_cotw2=dbquery("SELECT `u_banner`,`u_page`,`u_title` FROM `userProfiles` WHERE `u_id`=?", [$cotw]);
$result_cotw3=dbquery("SELECT count(1) as u_tlogins FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$cotw]);
$result_cotw4=dbquery("SELECT count(1) as u_logins FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$cotw]);
$data_cotw=array_merge(dbarray($result_cotw1),dbarray($result_cotw2),dbarray($result_cotw3),dbarray($result_cotw4));
$nick_r = $data_cotw['u_nick'];
$server_r = $data_cotw['u_server'];
$chat_r = $data_cotw['u_chat'];
$banner_r = $data_cotw['u_banner'];
$url_r = $data_cotw['u_page'];
$title_r = $data_cotw['u_title'];
$logins_r = $data_cotw['u_logins'];
$tlogins_r = $data_cotw['u_tlogins'];
$url=generateChatUrl($server_r, $chat_r, $url_r);
$label=($title_r!="") ? e($title_r) : $url;
$banner=e(safeUrl($banner_r));
if ($banner!=""){
	$link="<div style=\"text-align: center;\"><a href='$url' target='_blank'><img src='$banner' alt='".e($title_r)."' class='topliste_image' width='468px' height='60px'/><br />$label</a></div>";
}else{
	$cstring=e("server".$server_r."/".$chat_r);
	$link="<div style=\"width: 468px; margin: auto;\"><div class='no_banner'><span class='top_no_banner'><a href='$url' target='_blank'>".$cstring."</a></span><br /></div><a href='$url' target='_blank'>$label</a></div>";
}
$online=intval(@file_get_contents("http://server".(int)$server_r.".webkicks.de/".rawurlencode($chat_r)."/active/text"));
$word=($online==1)?"ist":"sind";
$ausgabe = "<div align='center'><table><tr><td>Besitzer:</td><td><strong>".e($nick_r)."</strong></td></tr><tr><td>Logins bisher:</td><td>".(int)$logins_r."</td></tr><tr><td>Logins heute:</td><td>".(int)$tlogins_r."</td></tr><tr><td>Momentan online:</td><td>".$online." User</td></tr></table></div><br />".$link;
?>
