<?php
use WkStats\Clock;
use WkStats\Database;
use WkStats\Session;

header('Content-type: text/xml');
require_once __DIR__ . '/../../../../bootstrap.php';
$U_ID=Session::userId();
if ($U_ID === null) {
	http_response_code(403);
	exit;
}

$result_reg=Database::query("SELECT `u_time`,`u_name` FROM `userData` WHERE `u_id` = ?", [$U_ID]);
$data_reg=Database::fetch($result_reg);
$reg=date("d.m.Y",$data_reg['u_time']);
$name=$data_reg['u_name'];

$result_total=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$U_ID]);
$data_total=Database::fetch($result_total);
$logins[0][0]=$data_total['anzahl'];

$result_total_reg=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0", [$U_ID]);
$data_total_reg=Database::fetch($result_total_reg);
$logins[0][1]=$data_total_reg['anzahl'];

$result_total_guest=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1", [$U_ID]);
$data_total_guest=Database::fetch($result_total_guest);
$logins[0][2]=$data_total_guest['anzahl'];

$result_heute=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)", [$U_ID, Clock::todayStart(), Clock::tomorrowStart()]);
$data_heute=Database::fetch($result_heute);
$logins[1][0]=$data_heute['anzahl'];

$result_heute_reg=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0 AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)", [$U_ID, Clock::todayStart(), Clock::tomorrowStart()]);
$data_heute_reg=Database::fetch($result_heute_reg);
$logins[1][1]=$data_heute_reg['anzahl'];

$result_heute_guest=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 1 AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)", [$U_ID, Clock::todayStart(), Clock::tomorrowStart()]);
$data_heute_guest=Database::fetch($result_heute_guest);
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
