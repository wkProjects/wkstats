<?php
$start=microtime(true);
require_once("includes/functions.inc.php");
$styles=array("blue","green","pink","orange","red");
$randomstyle=$styles[array_rand($styles)];
// Daten auslesen
if (isset($_COOKIE["PHPSESSID"])) {
  session_start();
}

if (isset($_SESSION['angemeldet']) && $_SESSION['angemeldet']){
	$result_reg=dbquery("SELECT 
	`u_time`,
	`u_style`,
	`u_banned`,
	`u_invisible`,
	`u_lastnews`,
	`u_rlogins`,
	`u_glogins`,
	`u_logins`,
	`u_trlogins`,
	`u_tglogins`,
	`u_tlogins` 
	FROM `userData` 
	JOIN `userLogins` 
	ON (userData.u_id = userLogins.u_id) 
	WHERE userData.u_id={$_SESSION['u_id']}");
	$data_reg=dbarray($result_reg);
	if ($data_reg['u_banned']==1){
		require("_logout.php");
	}
	$counttime=$data_reg['u_time'];
	$lastnews=$data_reg['u_lastnews'];
	$invisible=$data_reg['u_invisible'];
    	$myrlogins=$data_reg['u_rlogins'];
	$myglogins=$data_reg['u_glogins'];
	$mylogins=$data_reg['u_logins'];
	$mytrlogins=$data_reg['u_trlogins'];
	$mytglogins=$data_reg['u_tglogins'];
	$mytlogins=$data_reg['u_tlogins'];
	$navigation="<div id=\"navi\">
<ul>
<li class=\"navi\">
<a title=\"Zur&uuml;ck zur Startseite\" class=\"navigation\" href=\"/news\">Start</a>
</li>
<li class=\"navi\">
<a title=\"Deine Statistik\" class=\"navigation\" href=\"/statistik\">Statistik</a>
</li>
<li class=\"navi\">
<a title=\"Die Topliste aller Chats\" class=\"navigation\" href=\"/topliste\">Topliste</a>
</li>
<li class=\"navi\">
<a title=\"Codes f&uuml;r deinen Chat\" class=\"navigation\" href=\"/codes\">Codes</a>
</li>
<li class=\"navi\">
<a title=\"Unser Unterforum im Webkicks-Supportforum\" class=\"navigation\" href=\"https://www.webkicks.de/forum/wkstats-f30/\">Support</a>
</li>
</ul>
<div style=\"clear: left;\"></div>
</div>
";
$count=5;
}else{
	$navigation="<div id=\"navi\">
<ul>
<li class=\"navi\">
<a title=\"Zur&uuml;ck zur Startseite\" class=\"navigation\" href=\"/news\">Start</a>
</li>
<li class=\"navi\">
<a title=\"Melde dich bei uns an\" class=\"navigation\" href=\"/anmelden\">Anmelden</a>
</li>
<li class=\"navi\">
<a title=\"Die Topliste aller Chats\" class=\"navigation\" href=\"/topliste\">Topliste</a>
</li>
</ul>
<div style=\"clear: left;\"></div>
</div>
";
$count=3;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="de" lang="de">
<head>
    <title>wkstats.de - Deine kostenlose Chatanalyse!</title>
    <base href="<?=URL;?>" />
    <meta http-equiv="content-type" content="text/html" />
    <meta http-equiv="content-language" content="de" />
    <meta http-equiv="content-style-type" content="text/css" />
    <meta http-equiv="content-script-type" content="text/javascript"/>
    <meta name="description" content="Mit diesem kostenlosen Tool erfaehrst du was in deinem Webkicks-Chat so los ist, auch wenn du nicht da bist!" />
    <meta name="revisit-after" content="1 day" />
    <link href="/style/style.php?anzahl=<?=$count;?>" type="text/css" rel="stylesheet" />
    <link href="/style/<?=empty($data_reg['u_style']) ? "blue" : STYLESHEETS[$data_reg['u_style']];?>_style.css" type="text/css" rel="stylesheet" />


<link rel="apple-touch-icon" sizes="57x57" href="/apple-touch-icon-57x57.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="60x60" href="/apple-touch-icon-60x60.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="72x72" href="/apple-touch-icon-72x72.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="76x76" href="/apple-touch-icon-76x76.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="114x114" href="/apple-touch-icon-114x114.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="120x120" href="/apple-touch-icon-120x120.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="144x144" href="/apple-touch-icon-144x144.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="152x152" href="/apple-touch-icon-152x152.png?v=rMw5OANEqJ">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon-180x180.png?v=rMw5OANEqJ">
<link rel="icon" type="image/png" href="/favicon-32x32.png?v=rMw5OANEqJ" sizes="32x32">
<link rel="icon" type="image/png" href="/android-chrome-192x192.png?v=rMw5OANEqJ" sizes="192x192">
<link rel="icon" type="image/png" href="/favicon-96x96.png?v=rMw5OANEqJ" sizes="96x96">
<link rel="icon" type="image/png" href="/favicon-16x16.png?v=rMw5OANEqJ" sizes="16x16">
<link rel="manifest" href="/manifest.json?v=rMw5OANEqJ">
<link rel="shortcut icon" href="/favicon.ico?v=rMw5OANEqJ">
<meta name="apple-mobile-web-app-title" content="wkStats">
<meta name="application-name" content="wkStats">
<meta name="msapplication-TileColor" content="#2d89ef">
<meta name="msapplication-TileImage" content="/mstile-144x144.png?v=rMw5OANEqJ">
<meta name="theme-color" content="#ffffff">

<?php
  if (isset($metatags) && is_array($metatags)) {
    foreach ($metatags as $name => $content) {
      printf('<meta name="%s" content="%s">', $name, $content);
    }
  }
?>

<script type="text/javascript" language="JavaScript" src="/scripts/prototype.js"></script>
</head>

<body>
<div id="main">

<div id="header">
<h1>wkstats.de - Was ist los in deinem WK-Chat?</h1>
<p class="h1_text">Kostenloses Tool zum Analysieren der Besucher in deinem Webkicks-Chat inklusive Topliste.</p>
</div>

<div id="navi-wrapper">
	<?=$navigation;?>
</div>  

<?php
if (file_get_contents(BASE."___counting.txt")==0){
	require("_nocount.inc.php");
}

if (isset($mylogins) && $mylogins===0 && $_SESSION['angemeldet']){?>
<div id="no_login_counted">
    <div class="warning">
        <div class="warning_content">
            <h3>Herzlich willkommen, <?=$_SESSION['u_nick']?>!</h3>
            <p>Leider funktioniert wkstats.de erst wenn du unser Grundscript in deine Ank&uuml;ndigung (User + Gast) stellst. Unser Grundscript findest du <a href="/codes">hier</a>. Sobald der erste Login in deinem Chat gez&auml;hlt wurde, verschwindet diese Meldung ;-)</p>
            <p class="center" style="margin-top: 10px;"><img src="style/images/pfeil.png" alt="" /> <a href="/codes">Zu unseren Scripts</a> | <img src="style/images/pfeil.png" alt="" /> <a href="/ucp">Meine Daten anpassen</a></p>
        </div>
    </div>
</div>
<?php } ?>
