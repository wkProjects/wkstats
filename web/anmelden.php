<?php 
error_reporting(0);
require("_header.inc.php");
$notice="";
if ($_SESSION['angemeldet']){
	echo "<div id=\"content\">
	<div class=\"post\">
		<div class=\"post_head\"></div>
		<div class=\"post_content\">
			<div class=\"error\"><h3>Fehler!</h3><p>Du bist schon eingeloggt!</p></div>
		</div>
		<div class=\"post_foot\"></div>
	</div>
</div>";
	require("_sidebar.inc.php");
	require("_footer.inc.php");
	die();
}
switch (count($_POST)){
	case 0:
	break;
	default:
		if(empty($_POST['chatname']) || empty($_POST['passwort1']) || empty($_POST['passwort2']) || empty($_POST['nickname'])){
			$notice="<p class='error_text'>Es wurden nicht alle notwendigen Felder ausgef&uuml;llt!</p>";
			break;
		}
		$lp=file("http://server".$_POST['chatserver'].".webkicks.de/".$_POST['chatname']);
		if (!$lp){
			$notice="<p class='error_text'>Der Chat konnte nicht gefunden werden!</p>";
			break;
		}
		if ($_POST['passwort1']!=$_POST['passwort2']){
			$notice="<p class='error_text'>Die beiden Passw&ouml;rter sind nicht identisch!</p>";
			break;
		}
		if (preg_match("/^[0-9a-zA-Z_\.\+\-]+@[0-9A-Za-z_\.\-]+\.[a-zA-Z]{2,4}$/i",$_POST['email'])!=1){
			$notice="<p class='error_text'>Die eMail-Addresse hat kein g&uuml;ltiges Format!</p>";
			break;
		}
/*
		if (preg_match("/(hotmail\.de|hotmail\.com|live\.com|outlook\.com|msn\.com)$/", $_POST['email'])==1){
                        $notice.='<div class="note error">Derzeit werden hotmail.de, hotmail.com, live.com, msn.com und outlook.com nicht unterst&uuml;tzt</div>';
			break;
                }
*/
		if (checkuser($_POST['nickname'])){
			$notice="<p class='error_text'>Der Nickname ist bereits vergeben!</p>";
			break;
		}
		if (checkmail($_POST['email'])){
			$notice="<p class='error_text'>Diese eMail-Addresse wird bereits verwendet!</p>";
			break;
		}
		if (checkchat($_POST['chatserver'],$_POST['chatname'])){
			$notice="<p class='error_text'>F&uuml;r diesen Chat existiert bereits ein Eintrag!</p>";
			break;
		}
		if ($_POST['agb']!="ack"){
			$notice="<p class='error_text'>Du musst die Nutzungsbedingen akzeptieren!</p>";
			break;
		}
		$entry1=dbquery("INSERT INTO `userData` (`u_server`,`u_chat`,`u_pass`,`u_mail`,`u_time`,`u_nick`) VALUES (".dbescape($_POST['chatserver']).",'".dbescape($_POST['chatname'])."','".cryptpw($_POST['passwort1'])."','".dbescape($_POST['email'])."',".time().",'".dbescape($_POST['nickname'])."')");
		$entry2=dbquery("INSERT INTO `userLogins` (`u_logins`,`u_rlogins`,`u_glogins`,`u_tlogins`,`u_trlogins`,`u_tglogins`) VALUES (0,0,0,0,0,0)");
		$entry3=dbquery("INSERT INTO `userProfiles` (`u_banner`,`u_page`,`u_title`,`u_name`,`u_desc`) VALUES ('','','','','')");
		$update=dbquery("UPDATE `stats` SET `s_chats`=s_chats+1 WHERE `s_server`=".dbescape($_POST['chatserver'])."");
		if (!$entry1 || !$entry2 || !$entry3 || !$update){
			$notice="<p class='error_text'>Ein Datenbankfehler ist aufgetreten!</p>";
			break;
		}
		$notice="<p class='ok_text'>Die Registrierung war erfolgreich!</p>";
	break;
}
?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
            <h3>Anmelden</h3>
            <p>Du kannst dich bei uns kostenlos registrieren.</p>
            
            <?=$notice;?>
            <br />
            <form action="/anmelden" method="post">
                <table cellpadding="0" cellspacing="0" id="register">
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="nick">Nickname<span style="color:#F00;">*</span>:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="nickname" value="" id="nick" maxlength="20" /></td>
                        <td class="description">Du brauchst einen Nicknamen, um dich bei uns einloggen zu k&ouml;nnen.</td>
                    </tr> 
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="chatserver">Chatserver<span style="color:#F00;">*</span>:</label></td>
                        <td class="inputs" valign="top"><select size="1" id="chatserver" name="chatserver"><option value="1" selected="selected" >Server 1</option><option value="2">Server 2</option><option value="3">Server 3</option><option value="4">Server 4</option></select></td>
                        <td class="description">W&auml;hle den Server auf dem dein Chat registriert ist.</td>
                    </tr> 
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="chatname2">Chatname<span style="color:#F00;">*</span>:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="chatname" value="" id="chatname2" maxlength="20" /></td>
                        <td class="description">Wie hei&szlig;t dein Chat? (http://serverX.webkicks.de/<b style="color:#F00;">CID</b>)</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="passwort1">Passwort:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="passwort1" value="" id="passwort1" /></td>
                        <td class="description">Wähle ein m&ouml;glichst sicheres Passwort, denn du bist für alles verantwortlich, was mit deinem Account passiert.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="passwort2">Passwort best&auml;tigen:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="passwort2" value="" id="passwort2" /></td>
                        <td class="description">Um sicher zu gehen, dass du dich nicht vertippt hast, gebe dein Passwort erneut ein.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="email">E-Mail-Addresse (optional):</label></td>
                        <td class="inputs" valign="top"><input type="text" name="email" value="" id="email" /></td>
                        <td class="description">Solltest du dein Passwort vergessen kannst du ein neues anfordern.</td>
                    </tr>
                </table>
                <br />
            <p><strong>WICHTIG:</strong> Die mit einem &quot;<span style="color:#F00;font-weight:bold;">*</span>&quot; gekennzeichneten Felder kannst du sp&auml;ter nicht mehr &auml;ndern! Kontrolliere deine Eingaben also sorgf&auml;ltig.</p>
            <p>Solltest du keine E-Mail-Adresse angeben und dein Passwort vergessen ist kein Zugriff auf die Statistiken mehr möglich!</p>
            <br />
            <p><input value="ack" name="agb" id="agb" type="checkbox" /> <label for="agb" style="font-weight: normal;">Ich versichere, dass ich die <a href="/nutzungsbedingungen" target="_blank">Nutzungsbedingungen</a> und die <a href="/datenschutz" target="_blank">Angaben zum Datenschutz</a> gelesen, verstanden und akzeptiert habe.</label></p>
            <br />
            <p class="center"><button type="submit" name="ok"><img src="style/images/check.png" alt=""/>&nbsp;Ja, ich m&ouml;chte mich anmelden.</button>&nbsp;&nbsp;&nbsp;</p>
            </form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
