<?php
//SELECT count(1) as anzahl, count(1)/90 as avg, userData.u_server, userData.u_chat, userProfiles.* FROM `logins` JOIN userData JOIN userProfiles ON logins.l_u_id = userData.u_id AND logins.l_u_id = userProfiles.u_id WHERE l_valid=1 AND l_timestamp > NOW() - INTERVAL 90 Day GROUP BY l_u_id ORDER BY anzahl DESC
require("../includes/functions.inc.php"); 
   header('Content-type: text/xml;charset=UTF-8');
   if (session_status() == PHP_SESSION_NONE){
     session_start();
   }
?>
<?="<?xml version=\"1.0\" encoding=\"UTF-8\"?>"?>

<?php
	$tlstring="(userLogins.u_logins/CEILING((".time()."-userData.u_time)/(24*60*60)))";
	$seite = (array_key_exists('seite', $_REQUEST) && is_numeric($_REQUEST['seite']))?$_REQUEST['seite']:1;
	$eintraege_pro_seite = 15;
	$result = dbquery("SELECT userData.u_id FROM userData JOIN userLogins ON (userData.u_id = userLogins.u_id) WHERE userData.u_banned=0 AND userData.u_aktiv=1 AND userData.u_invisible=0 AND $tlstring>0 ORDER BY $tlstring DESC");
	$menge = dbrows($result);
	$wieviel_seiten = ceil($menge / $eintraege_pro_seite);
	$start = $seite * $eintraege_pro_seite - $eintraege_pro_seite;
	$mul=($seite-1)*$eintraege_pro_seite;
	$pageresult=dbquery("SELECT userData.u_id AS u_id,
	userProfiles.u_page,
	userProfiles.u_banner,
	userProfiles.u_title,
	userData.u_server,
	userData.u_chat,
	userLogins.u_logins,
	$tlstring AS u_toplist
	FROM userData JOIN userLogins JOIN userProfiles ON (userData.u_id = userLogins.u_id AND userData.u_id=userProfiles.u_id) WHERE userData.u_banned=0 AND userData.u_aktiv=1 AND userData.u_invisible=0 AND $tlstring>0 ORDER BY $tlstring DESC
	LIMIT ".$start.", ".$eintraege_pro_seite."");
//VARIABLEN UND QUERIES ENDE
	$toplist ="";
	$toplist.="<toplist page=\"".$seite."\" pages=\"".$wieviel_seiten."\">";
	$i=1;
	while ($data=dbarray($pageresult)){
		foreach ($data as $key => $value){
			$$key=$value;
		}
		$place=$i+$mul;
		$id=$u_id;
		if ($u_page!=""){
			$url=$u_page;
		}else{
			$url="http://server$u_server.webkicks.de/$u_chat";
		}
		$toplist.= "
	<rank id=\"$place\">
		<id>$id</id>
		<name>".xmlspecialchars(strip_tags($u_title))."</name>
		<banner>".xmlspecialchars(strip_tags($u_banner))."</banner>
		<link>".xmlspecialchars(strip_tags($url))."</link>
		<chat>".xmlspecialchars("server".$u_server."/".$u_chat)."</chat>
		<stats>".round($u_toplist,2)."/".$u_logins."</stats>
	</rank>";
		$i++;
		//echo $u_title."<br>";
	}
	$toplist.="\n</toplist>";
	echo $toplist;
?>
