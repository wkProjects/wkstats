<?php
header('Content-type: text/xml');
require("../../../includes/functions.inc.php");
$U_ID=statsUserId();
if ($U_ID === null) {
	http_response_code(403);
	exit;
}

$result_reg=dbquery("SELECT `u_time`,`u_name` FROM `userData` JOIN `userProfiles` ON (userData.u_id = userProfiles.u_id) WHERE userData.u_id = ?", [$U_ID]);
$data_reg=dbarray($result_reg);
$reg=date("d.m.Y",$data_reg['u_time']);
$name=$data_reg['u_name'];

$result_total=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$U_ID]);
$data_total=dbarray($result_total);
$logins[0][0]=$data_total['anzahl'];

$result_total_reg=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0", [$U_ID]);
$data_total_reg=dbarray($result_total_reg);
$logins[0][1]=$data_total_reg['anzahl'];

$result_total_guest=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1", [$U_ID]);
$data_total_guest=dbarray($result_total_guest);
$logins[0][2]=$data_total_guest['anzahl'];

$result_heute=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$U_ID]);
$data_heute=dbarray($result_heute);
$logins[1][0]=$data_heute['anzahl'];

$result_heute_reg=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$U_ID]);
$data_heute_reg=dbarray($result_heute_reg);
$logins[1][1]=$data_heute_reg['anzahl'];

$result_heute_guest=dbquery("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$U_ID]);
$data_heute_guest=dbarray($result_heute_guest);
$logins[1][2]=$data_heute_guest['anzahl'];
?>
<?xml version="1.0" encoding="UTF-8"?>
<stats>
<logins type="total">
<lg type="total"><?=$logins[0][0]?></lg>
<lg type="reg"><?=$logins[0][1]?></lg>
<lg type="guest"><?=$logins[0][2]?></lg>
</logins>
<logins type="today">
<lg type="total"><?=$logins[1][0]?></lg>
<lg type="reg"><?=$logins[1][1]?></lg>
<lg type="guest"><?=$logins[1][2]?></lg>
</logins>
</stats>
