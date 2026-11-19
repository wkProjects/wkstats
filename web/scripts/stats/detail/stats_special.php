<?php
if (isset($_COOKIE["PHPSESSID"])) {
  session_start();
}
require("../../../includes/functions.inc.php"); 
header("Content-Type: text/javascript");
sajax_init();
sajax_export("refresh_special");
sajax_handle_client_request();
$sajax_request_type = "POST";

function refresh_special($d,$m,$y,$h,$mi,$s,$d2,$m2,$y2,$h2,$mi2,$s2,$tl){

	$U_ID=(array_key_exists('u_id', $_GET) && is_numeric($_GET['u_id']))?$_GET['u_id']:$_SESSION['u_id'];
	$ur=dbquery("SELECT `u_time` FROM `userData` WHERE `u_id`=?", [$U_ID]);
	$ud=dbarray($ur);
	$since=$ud['u_time'];
	$tlnum=(is_numeric($tl))?intval($tl):10;
	//QUERIES
	$logins=Array();
	$start=mktime($h,$mi,0,$m,$d,$y);
	$end=mktime($h2,$mi2,0,$m2,$d2,$y2);
	$result_users=dbquery("SELECT COUNT(l_user) as anzahl
	FROM logins
	WHERE (`l_u_id` = ?) AND (`l_gast` = '0') AND (`l_time` >= ?) AND (`l_time` <= ?) AND (`l_time` >= ?) AND `l_valid`=1", [$U_ID, $start, $end, $since]);
	$users=dbarray($result_users);
	$logins[1]=$users['anzahl'];

	$result_guests=dbquery("SELECT COUNT(l_u_id) as anzahl
	FROM logins
	WHERE (`l_u_id` = ?) AND (`l_gast` = '1') AND (`l_time` >= ?) AND (`l_time` <= ?) AND (`l_time` >= ?) AND `l_valid`=1", [$U_ID, $start, $end, $since]);
	$guests=dbarray($result_guests);
	$logins[2]=$guests['anzahl'];

	$logins[0]=$logins[1]+$logins[2];
	$result_top=dbquery("SELECT l_user, COUNT(l_u_id) as anzahl
	FROM logins
	WHERE (`l_u_id` = ?) AND (`l_gast` = '0') AND (`l_time` >= ?) AND (`l_time` <= ?) AND (`l_time` >= ?) AND `l_valid`=1 AND `l_user` != '- anonym -'
	GROUP BY l_user
	ORDER BY COUNT(l_u_id) DESC
	LIMIT 0, $tlnum", [$U_ID, $start, $end, $since]);
	//TOPLISTE
	$j=1;
	$toplist="";
	while ($data_top=dbarray($result_top)){
		$toplist.="<tr class='hover_darkblue'><td style='width: 15px;'>".$j.".</td><td style='width: 295px;'>".$data_top['l_user']."</td><td>".$data_top['anzahl']."&nbsp;(".round((($data_top['anzahl']/$logins[0])*100),2)." %)</td></tr>";
		$j++;
	}
	$op="	<div class='post'>
		<div class='post_head'></div>
		<div class='post_content'>
			<h3>Statistiken</h3>
			<table cellpadding='3' cellspacing='1'>
				<tr>
					<td class='most_logins_top'>Insgesamt:</td>
				</tr>
				<tr>
					<td>
						<table style='border: 0px; width: 325px;' cellpadding='1' cellspacing='1'>
							<tr class='hover_blue'>
								<td><b>Logins:</b></td>
								<td>".$logins[0]."</td>
							</tr>
							<tr class='hover_blue'>
								<td><img src='style/images/rot2.png' alt='' /> Davon registriert:</td>
								<td>".$logins[1]."</td>
							</tr>
							<tr class='hover_blue'>
								<td><img src='style/images/gruen2.png' alt='' /> Davon Gäste:</td>
								<td>".$logins[2]."</td>
							</tr>
						</table>
						<br />
						<table style='border: 0px; width: 320px;' cellpadding='0' cellspacing='0'>
							<tr>
								<td>".showgraph($logins[1],$logins[2])."</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>
		</div>
		<div class='post_foot'></div>
	</div>
	
	<div class='post'>
		<div class='post_head'></div>
		<div class='post_content'>
			<h3>Topliste</h3>
			<table cellpadding='1' cellspacing='1'>
			<tr>
			<td valign='top'>
				<table id='toplist_total'>".$toplist."</table>
			</td>
		</tr>
	</table>
		</div>
		<div class='post_foot'></div>
	</div>";
return $op;
}

sajax_show_javascript();
?>
function refresh_special(){
	x_refresh_special($F("f_d"),$F("f_m"),$F("f_y"),$F("f_h"),$F("f_mi"),$F("f_s"),$F("t_d"),$F("t_m"),$F("t_y"),$F("t_h"),$F("t_mi"),$F("t_s"),$F("tlnum"),show_special);
	$("submit").disable();
	$("submit").setValue("Bitte warten...");
}
function show_special(op){
	$("specialstats").innerHTML=op;
	$("submit").enable();
	$("submit").setValue("Zeig mir meine Statistiken!");
}
