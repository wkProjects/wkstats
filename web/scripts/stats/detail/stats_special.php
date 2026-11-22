<?php
use WkStats\Database;
use WkStats\Format;
use WkStats\Session;

require_once __DIR__ . '/../../../../bootstrap.php';

// AJAX request: return the statistics as an HTML fragment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$U_ID=Session::userId();
	if ($U_ID === null) {
		http_response_code(403);
		exit;
	}
	header("Content-Type: text/html; charset=utf-8");
	$p=function ($k) { return (int)($_POST[$k] ?? 0); };
	echo refresh_special($U_ID,$p('f_d'),$p('f_m'),$p('f_y'),$p('f_h'),$p('f_mi'),$p('f_s'),$p('t_d'),$p('t_m'),$p('t_y'),$p('t_h'),$p('t_mi'),$p('t_s'),(string)($_POST['tlnum'] ?? ''));
	exit;
}
http_response_code(405);
exit;


function refresh_special(int $U_ID,$d,$m,$y,$h,$mi,$s,$d2,$m2,$y2,$h2,$mi2,$s2,$tl){

	$ur=Database::query("SELECT `u_time` FROM `userData` WHERE `u_id`=?", [$U_ID]);
	$ud=Database::fetch($ur);
	$since=$ud['u_time'];
	$tlnum=(is_numeric($tl))?min(50, max(1, intval($tl))):10;
	//QUERIES
	$logins=Array();
	$start=mktime($h,$mi,0,$m,$d,$y);
	$end=mktime($h2,$mi2,0,$m2,$d2,$y2);
	$result_users=Database::query("SELECT COUNT(l_user) as anzahl
	FROM logins
	WHERE (`l_u_id` = ?) AND (`l_gast` = '0') AND (`l_timestamp` >= FROM_UNIXTIME(?)) AND (`l_timestamp` <= FROM_UNIXTIME(?)) AND (`l_timestamp` >= FROM_UNIXTIME(?)) AND `l_valid`=1", [$U_ID, $start, $end, $since]);
	$users=Database::fetch($result_users);
	$logins[1]=$users['anzahl'];

	$result_guests=Database::query("SELECT COUNT(l_u_id) as anzahl
	FROM logins
	WHERE (`l_u_id` = ?) AND (`l_gast` = '1') AND (`l_timestamp` >= FROM_UNIXTIME(?)) AND (`l_timestamp` <= FROM_UNIXTIME(?)) AND (`l_timestamp` >= FROM_UNIXTIME(?)) AND `l_valid`=1", [$U_ID, $start, $end, $since]);
	$guests=Database::fetch($result_guests);
	$logins[2]=$guests['anzahl'];

	$logins[0]=$logins[1]+$logins[2];
	$result_top=Database::query("SELECT l_user, COUNT(l_u_id) as anzahl
	FROM logins
	WHERE (`l_u_id` = ?) AND (`l_gast` = '0') AND (`l_timestamp` >= FROM_UNIXTIME(?)) AND (`l_timestamp` <= FROM_UNIXTIME(?)) AND (`l_timestamp` >= FROM_UNIXTIME(?)) AND `l_valid`=1 AND `l_user` != '- anonym -'
	GROUP BY l_user
	ORDER BY COUNT(l_u_id) DESC
	LIMIT 0, $tlnum", [$U_ID, $start, $end, $since]);
	//TOPLISTE
	$j=1;
	$toplist="";
	while ($data_top=Database::fetch($result_top)){
		$toplist.="<tr class='hover_darkblue'><td style='width: 15px;'>".$j.".</td><td style='width: 295px;'>".htmlspecialchars($data_top['l_user'])."</td><td>".$data_top['anzahl']."&nbsp;(".round((($data_top['anzahl']/$logins[0])*100),2)." %)</td></tr>";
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
								<td>".Format::loginGraph($logins[1],$logins[2])."</td>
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

