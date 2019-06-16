<?php
header('Content-type: text/xml');
require("../../../includes/functions.inc.php");
$tlnum=$_POST['tlnum']?intval($_POST['tlnum']):10;
$U_ID=(empty($_POST['id']))?$_SESSION['u_id']:$_POST['id'];
$ur=dbquery("SELECT `u_time` FROM `userData` WHERE `u_id`=$U_ID");
$ud=dbarray($ur);
$since=$ud['u_time'];
$hnm=date("H");
$mnm=date("i");
$snm=date("s");
$zeitheute=$hnm*60*60+$mnm*60+$snm;
$heute=time()-$zeitheute;

$result_top_total=dbquery("SELECT `l_user`, COUNT(`l_u_id`) as anzahl
FROM `logins`
WHERE `l_u_id` = $U_ID AND `l_gast`=0 AND `l_time`>=$since AND `l_valid`=1 AND `l_user` != '- anonym -'
GROUP BY `l_user`
ORDER BY COUNT(l_u_id) DESC
LIMIT 0, $tlnum");
$result_top_heute=dbquery("SELECT `l_user`, COUNT(`l_u_id`) as anzahl
FROM `logins`
WHERE `l_u_id` = $U_ID AND `l_gast`=0 AND `l_time`>=$since AND `l_time`>=$heute AND `l_valid`=1 AND `l_user` != '- anonym -'
GROUP BY `l_user`
ORDER BY COUNT(l_u_id) DESC
LIMIT 0, $tlnum");
$i=$j=1;
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>";
echo "<stats>";
echo "<toplist type=\"total\">";
while ($data_top_total=dbarray($result_top_total)){
	echo "<user place=\"$i\" num=\"{$data_top_total['anzahl']}\">{$data_top_total['l_user']}</user>";
	$i++;
}
echo "</toplist>";
echo "<toplist type=\"today\">";
while ($data_top_heute=dbarray($result_top_heute)){
	echo "<user place=\"$j\" num=\"{$data_top_heute['anzahl']}\">{$data_top_heute['l_user']}</user>";
	$j++;
}
echo "</toplist>";
echo "</stats>";
?>
