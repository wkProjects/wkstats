<?php
ini_set("default_socket_timeout", 2);
error_reporting(E_ALL & ~E_DEPRECATED);
require_once __DIR__ . '/../../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->safeLoad();

header("Content-Security-Policy: default-src 'self' ; script-src 'self' 'unsafe-inline' 'unsafe-eval' ; style-src 'self' 'unsafe-inline' ; img-src * ; frame-ancestors https://*.webkicks.de ; form-action 'self' ; base-uri https://". $_SERVER['SERVER_NAME'] ."; manifest-src 'self' ;");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
header("X-XSS-Protection: 1; mode=block");
$locale  = setlocale(LC_TIME, 'de_DE.utf8');
$folder_level = "";
$i = 0;
define("BASE", $_SERVER["DOCUMENT_ROOT"]."/");
//define("INC", BASE."includes");
if ($_ENV['USE_FORWARDED_HEADERS'] === "1") {
  define("URL", $_SERVER['HTTP_X_FORWARDED_PROTO'] . "://" . $_SERVER['HTTP_X_FORWARDED_HOST']."/");
} else {
  define("URL", $_SERVER["REQUEST_SCHEME"]."://".$_SERVER['HTTP_HOST']."/");
}
const STYLESHEETS = ["blue","gray","green","orange","pink","red"];
const STYLENAMES = ["Blau","Grau","GrÃ¼n","Orange","Pink","Rot"];
require(BASE."scripts/sajax.inc.php");

function dbconnect() {
        $db_connect = mysqli_init();
        if (intval($_ENV["DB_SSL"]) === 1 && !in_array($_ENV['DB_HOST'], ["127.0.0.1", "localhost"])) {
                $db_connect->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
                $db_connect->ssl_set(NULL, NULL, $_ENV["DB_SSL_CA_FILE"], NULL, NULL);
        }
        $db_connect->real_connect($_ENV["DB_HOST"], $_ENV["DB_USER"], $_ENV["DB_PASS"], $_ENV["DB_NAME"], $_ENV["DB_PORT"]);
//	$db_connect = mysqli_connect($_ENV["DB_HOST"], $_ENV["DB_USER"], $_ENV["DB_PASS"], $_ENV["DB_NAME"]);
	$db_connect->set_charset('utf8mb4');
	if (!$db_connect) {
		die("<div style='font-family:Verdana;text-align:center;'><strong>Konnte keine Datenbankverbindung aufbauen</strong></div>");
	}
return $db_connect;
}


$dblink = dbconnect();

function dbquery($query) {
	global $dblink;
	$result = mysqli_query($dblink, $query);
	if ($result === false) {
		echo mysqli_error($dblink);
		return false;
	} else {
		return $result;
	}
}
function dbescape($query) {
	global $dblink;
	$result=mysqli_real_escape_string($dblink, $query);
	return $result;
}


function dbrows($query) {
	global $dblink;
	$result = mysqli_num_rows($query);
	return $result;
}

function dbarray($query) {
	global $dblink;
	$result = mysqli_fetch_array($query);
	if (!$result) {
		echo mysqli_error($dblink);
		return false;
	} else {
		return $result;
	}
}

function getNameById($id){
	$result_name=dbquery("SELECT `u_nick` FROM `userData` WHERE `u_id`='".dbescape($id)."' LIMIT 1");
        $data_name=dbarray($result_name);
        $name=$data_name['u_nick'];
	return $name;
}

function convertByte($num){
	if ($num<1024){
		return $num." B";
	}elseif ($num/1024 < 1024){
		return round($num/1024,2)." KB";
	}elseif ($num/(1024*1024) < 1024){
		return round($num/(1024*1024),2)." MB";
	}elseif ($num/(1024*1024*1024) < 1024){
		return round($num/(1024*1024*1024),2)." GB";
	}
}

function redirect($location, $script = true) {
	if (!$script) {
		header("Location: ".str_replace("&amp;", "&", $location));
		exit;
	} else {
		die("<script type='text/javascript'>document.location.href='".str_replace("&amp;", "&", $location)."'</script>\n");
		exit;
	}
}

function checkchat($s,$c) {
	$result=dbquery("SELECT `u_id` FROM `userData` WHERE `u_server`=".dbescape($s)." AND `u_chat`='".dbescape($c)."' LIMIT 1");  
	return dbrows($result)==1;
}

function checkuser($str) {
	$result=dbquery("SELECT `u_id` FROM `userData` WHERE `u_nick`='".dbescape($str)."'");
	return dbrows($result)>0;
}

function checkmail($str) {
	$result=dbquery("SELECT `u_id` FROM `userData` WHERE `u_mail`='".dbescape($str)."'");
	return dbrows($result)>0;
}

function checkbanner($banner){
	preg_match_all("/(gif)|(jpg)|(png)$/i",$banner,$ext1);
	$ext=strtolower($ext1[0][0]);
	if ($ext==""){
		return "ext";
	}else{
/*		switch ($ext){
			case "gif": $im=imagecreatefromgif($banner); break;
			case "jpg": $im=imagecreatefromjpeg($banner); break;
			case "png": $im=imagecreatefrompng($banner); break;
		}*/
		$im = imagecreatefromstring(file_get_contents($banner));
		$width=@imagesx($im);
		$height=@imagesy($im);
		if ($width>500 || $height>100){
			return "size";
		}
		if (empty($width) || empty($height)){
			return "url";
		}
	}
	return "ok";
}

function showgraph($x,$y) {
	if ($x==0 && $y==0){
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td style='width:100%;border:1px solid #000;text-align:center;'><small style='font-weight: bold;'>Keine Logins gez&auml;hlt :(</small></td></tr></table>";
	}elseif ($x==0){
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td class='guest_graph' style='width:100%;'><small style='font-weight: bold;'>100%</small></td></tr></table>";
	}elseif ($y==0){
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td class='reg_graph' style='width:100%;'><small style='font-weight: bold;'>100%</small></td></tr></table>";
	}else{
		$total=$x+$y;
		$a=round(($x/$total)*100);
		$b=round(($y/$total)*100);
		$a=str_replace(",",".",$a);
		$b=str_replace(",",".",$b);
		$graph = "<table style='width:320px;' cellspacing='0'><tr><td class='reg_graph' style='width:".$a."%;'><small style='font-weight: bold;'>".$a."%</small></td><td class='guest_graph' style='width:".$b."%;'><small style='font-weight: bold;'>".$b."%</small></td></tr></table>";
	}
	return $graph;
}

function xml_character_encode($string, $trans='') {
	$trans = (is_array($trans)) ? $trans : get_html_translation_table(HTML_ENTITIES, ENT_QUOTES);
	foreach ($trans as $k=>$v){
		$trans[$k]= "&#".ord($k).";";
	}
	return strtr($string, $trans);
} 

function parseSpecial($str){
	$umlaute=array("&","ä","ö","ü","ß","Ä","Ö","Ü");
	$entities=array("&amp;","&auml;","&ouml;","&uuml;","&szlig;","&Auml;","&Ouml;","&Uuml;");
	return str_replace($umlaute,$entities,$str);
}
function xmlspecialchars($text) {
   return str_replace('&#039;', '&apos;', htmlspecialchars($text, ENT_QUOTES));
}

function parse_smilies($inhalt) {
	$inhalt = preg_replace("/:-?\)/si", "$1<img src=\"style/images/smileys/happy.png\" alt=\":-)\" />", $inhalt);
	$inhalt = preg_replace("/:-?\(/si", "<img src=\"style/images/smileys/unhappy.png\" alt=\":-(\" />", $inhalt);
	$inhalt = preg_replace("/:-?D/si", "<img src=\"style/images/smileys/lach.png\" alt=\":-D\" />", $inhalt);
	$inhalt = preg_replace("/:-?P/si", "<img src=\"style/images/smileys/zunge.png\" alt=\":-P\" />", $inhalt);
	$inhalt = preg_replace("/;-?\)/si", "<img src=\"style/images/smileys/zwinker.png\" alt=\";-)\" />", $inhalt);
	return $inhalt;
}

function formatExistTime(DateInterval $interval) {
    $result = "";
    if ($interval->y) { $result .= $interval->format("%y Jahren"); }
    if ($interval->m) { $result .= $interval->format(", %m Monaten"); }
    if ($interval->d) { $result .= $interval->format(" und %d Tagen "); }

    return $result;
}

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/passwords.inc.php';
require_once __DIR__ . '/toplist.inc.php';

