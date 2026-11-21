<?php
if (isset($_COOKIE["PHPSESSID"])) {
  session_start();
}
require("../../../includes/functions.inc.php"); 

// AJAX request: return the statistics as an HTML fragment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	header("Content-Type: text/html; charset=utf-8");
	$p=function ($k) { return (int)($_POST[$k] ?? 0); };
	echo refresh_special($p('f_d'),$p('f_m'),$p('f_y'),$p('f_h'),$p('f_mi'),$p('f_s'),$p('t_d'),$p('t_m'),$p('t_y'),$p('t_h'),$p('t_mi'),$p('t_s'),(string)($_POST['tlnum'] ?? ''));
	exit;
}
header("Content-Type: text/javascript");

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

?>
// Posts back to the URL this script was loaded from (keeps ?u_id= on the admin page)
var special_url=<?=json_encode($_SERVER['REQUEST_URI'], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES);?>;
function refresh_special(){
	var submit=document.getElementById("submit");
	var params=new URLSearchParams();
	["f_d","f_m","f_y","f_h","f_mi","f_s","t_d","t_m","t_y","t_h","t_mi","t_s","tlnum"].forEach(function (id) {
		params.append(id, document.getElementById(id).value);
	});
	submit.disabled=true;
	submit.value="Bitte warten...";
	fetch(special_url, {method: "POST", body: params})
		.then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
		.then(show_special)
		.catch(function () { alert("Fehler"); show_special(null); });
}
function show_special(op){
	var submit=document.getElementById("submit");
	if (op!==null) document.getElementById("specialstats").innerHTML=op;
	submit.disabled=false;
	submit.value="Zeig mir meine Statistiken!";
}
