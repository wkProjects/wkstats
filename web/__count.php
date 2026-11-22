<?php
use WkStats\Accounts;
use WkStats\Database;

// Own session for counting (separate from the login session). Together with the nickname check below,
// it stops the same browser from being counted again within 30 minutes. It can't stop other browsers.
session_name("wkcount");
session_set_cookie_params([
  "lifetime" => 1800,
  "secure" => true,
  "samesite" => "None"
]);
session_start();

$fetchDest = $_SERVER['HTTP_SEC_FETCH_DEST'] ?? '';
        if ($fetchDest === "iframe") {
                header("Content-Type: text/html");
        } elseif ($fetchDest === "script") {
                header("Content-Type: text/javascript");
        }

header("Access-Control-Allow-Origin: *");
require_once __DIR__ . '/../bootstrap.php';
$active=(($_ENV["COUNTING"] ?? '') === "1");
$valid=0;
$delay=30*60;
$referrer=$_SERVER['HTTP_REFERER'] ?? '';
// Nur, wenn der Referrer-Header nicht vollständig ist nutzen wir den per GET übertragenen
if (preg_match('%https?:\/\/server([0-4])\.webkicks\.de\/$%', $referrer) === 1) {
	$referrer = base64_decode((string)($_GET['referrer'] ?? ''));
}

//Daten aus Referrer holen

preg_match_all("%https?:\/\/server([0-4])\.webkicks\.de\/(" . Accounts::CHAT_NAME . ")\/(?:(guest)|chat)?_?st(?:ream)?\/([0-9A-Za-z_]{2,20})/%", $referrer, $chatdata);

$server = $chatdata[1][0] ?? '';
$cid = $chatdata[2][0] ?? '';
$gast = intval(!empty($chatdata[3][0]));
$user = $chatdata[4][0] ?? '';
$user = array_key_exists('HTTP_DNT', $_SERVER) && $_SERVER['HTTP_DNT'] === "1" ? "- anonym -" : $user;
$user = array_key_exists('HTTP_SEC_GPC', $_SERVER) && $_SERVER['HTTP_SEC_GPC'] === "1" ? "- anonym -" : $user;

if ($server=="" || $cid=="" || !$active){ //Kommt die Anfrage wirklich aus dem Chat?
	if ($fetchDest === "iframe") {
		echo file_get_contents(__DIR__ . "/countscript.html");
	} elseif ($fetchDest === "script") {
		echo file_get_contents(__DIR__ . "/countscript.js");
	}
	exit();
}else{
	$result=Database::query("SELECT `u_id` FROM `userData` WHERE (`u_server` = ?) AND (`u_chat` = ?) AND (`u_aktiv` = 1) AND (`u_banned` = 0)", [$server, $cid]); //User-ID besorgen
	if (Database::rows($result)==1){  //Gibt es diesen User und ist er aktiv, dann
		$data=Database::fetch($result);
		$U_ID=$data['u_id'];
		$valid=1;
		//Zeitsperren- und Usernamenprüfung
		$result2=Database::query("SELECT `l_id` FROM `logins` WHERE `l_u_id` = ? AND `l_user` = ? AND `l_user` != '- anonym -' AND `l_timestamp` >= NOW() - INTERVAL $delay SECOND", [$U_ID, $user]);
		if (Database::rows($result2)>=1 || (array_key_exists("c_".$U_ID, $_SESSION) && time() < $_SESSION["c_".$U_ID]+$delay)){
			$valid=0;
		}

		Database::query("INSERT INTO `logins` (`l_user`,`l_gast`,`l_server`,`l_cid`,`l_u_id`,`l_valid`) VALUES (?,?,?,?,?,?)", [$user, $gast, $server, $cid, $U_ID, $valid]);
		if ($valid==1){
			$_SESSION["c_".$U_ID]=time();
			$which_u=($gast==0)?"`u_rlogins`":"`u_glogins`";
			$which_tu=($gast==0)?"`u_trlogins`":"`u_tglogins`";
			$which_s=($gast==0)?"`s_rlogins`":"`s_glogins`";
			$which_ts=($gast==0)?"`s_trlogins`":"`s_tglogins`";
			//EINTRAGEN
			Database::query("UPDATE `stats` SET ".$which_s."=".$which_s."+1, `s_logins`=`s_logins`+1, ".$which_ts."=".$which_ts."+1, `s_tlogins`=`s_tlogins`+1 WHERE `s_server`=?", [$server]);
			Database::query("INSERT INTO `statsMonth` (`day`,`logins`) VALUES (?,1) ON DUPLICATE KEY UPDATE `logins`=`logins`+1", [date("Y_m_d")]);
		}
	}
}
echo '/' . '*';
echo 'Login: '.$user.' in server'.$server.'/'.$cid . PHP_EOL;
echo 'Status: ' . ($valid ? 'Gültig' : 'Ungültig') . PHP_EOL;
echo '*' . '/';
