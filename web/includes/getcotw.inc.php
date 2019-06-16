<?php
$result_cotw1=dbquery("SELECT `u_nick`,`u_server`,`u_chat` FROM `userData` WHERE `u_id`=(SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1)");
$result_cotw2=dbquery("SELECT `u_banner`,`u_page`,`u_title` FROM `userProfiles` WHERE `u_id`=(SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1)");
$result_cotw3=dbquery("SELECT `u_logins`,`u_tlogins` FROM `userLogins` WHERE `u_id`=(SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1)");
$data_cotw=array_merge(dbarray($result_cotw1),dbarray($result_cotw2),dbarray($result_cotw3));
$nick_r = $data_cotw['u_nick'];
$server_r = $data_cotw['u_server'];
$chat_r = $data_cotw['u_chat'];
$banner_r = $data_cotw['u_banner'];
$url_r = $data_cotw['u_page'];
$title_r = $data_cotw['u_title'];
$logins_r = $data_cotw['u_logins'];
$tlogins_r = $data_cotw['u_tlogins'];
if ($url_r!=""){
	$url=$url_r;
}else{
	$url="http://server".$server_r.".webkicks.de/".$chat_r."";
}
if ($banner_r!=""){
	$link="<div style=\"text-align: center;\"><a href='$url' target='_blank'><img src='".$banner_r."' alt='".$title_r."' class='topliste_image' width='468px' height='60px'/><br />";if($title_r!=""){$link.= htmlentities($title_r);}else{$link.= $url;} $link.= "</a></div>";
}else{
	$cstring="server".$server_r."/".$chat_r;
	$link="<div style=\"width: 468px; margin: auto;\"><div class='no_banner'><span class='top_no_banner'><a href='$url' target='_blank'>".$cstring."</a></span><br /><!--<span class='beschreibung_no_banner'><a href='$url' target='_blank'>".$title_r."</a></span>--></div><a href='$url' target='_blank'>";if($title_r!=""){$link.= $title_r;}else{$link.= $url;}$link.= "</a></div>";
}
$online=intval(file_get_contents("http://server$server_r.webkicks.de/$chat_r/active/text"));
$word=($online==1)?"ist":"sind";
$ausgabe = "<div align='center'><table><tr><td>Besitzer:</td><td><strong>".$nick_r."</strong></td></tr><tr><td>Logins bisher:</td><td>".$logins_r."</td></tr><tr><td>Logins heute:</td><td>".$tlogins_r."</td></tr><tr><td>Momentan online:</td><td>".$online." User</td></tr></table></div><br />".$link;
?>
