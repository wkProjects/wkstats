<?php
require("../includes/functions.inc.php");
$start=microtime(true);
$month=date("n");
$month2=($month==1)?12:$month-1;
$jahreswechsel=($month==1)?1:0;
$year=date("Y");
$year2=date("Y")-$jahreswechsel;
$sekunden_pro_tag=60*60*24;
$monate=array(1 => 31, 2 => 28+intval(date("L")), 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31);
$tage_diesen_monat=$monate[$month];
$tage_letzten_monat=$monate[$month2];
$erster_des_monats=mktime(0,0,0,$month,1,$year);
$erster_des_letzten_monats=mktime(0,0,0,$month2,1,$year2);
 $a=array();
 $b=array();
 dbquery("TRUNCATE TABLE `statsMonth`");
for ($j=1;$j<=max($tage_diesen_monat,date("j"));$j++){
	$day=($j<10)?"0".$j:$j;
	$r=dbquery("SELECT count(`l_id`) AS `anzahl` FROM `logins` WHERE `l_time`>=".mktime(0,0,0,$month,$j,$year)." AND `l_time`<".mktime(0,0,0,$month,$j+1,$year)." AND `l_valid`=1");
	$d=dbarray($r);
	dbquery("INSERT INTO `statsMonth` (`day`,`logins`) VALUES ('".$month."_".$day."',{$d['anzahl']}) ON DUPLICATE KEY UPDATE `logins`=`logins`+1");
}
for ($k=1;$k<=$tage_letzten_monat;$k++){
	$day=($k<10)?"0".$k:$k;
	$r=dbquery("SELECT count(`l_id`) AS `anzahl` FROM `logins` WHERE `l_time`>=".mktime(0,0,0,$month2,$k,$year2)." AND `l_time`<".mktime(0,0,0,$month2,$k+1,$year2)." AND `l_valid`=1");
	$d=dbarray($r);
	dbquery("INSERT INTO `statsMonth` (`day`,`logins`) VALUES ('".$month2."_".$day."',1) ON DUPLICATE KEY UPDATE `logins`=`logins`+1");
}
?>
