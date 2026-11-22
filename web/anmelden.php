<?php
use WkStats\Accounts;
use WkStats\Database;
use WkStats\Embed;
use WkStats\Password;

require("_header.inc.php");
$notice="";
if (!empty($_SESSION['angemeldet'])){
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
// Form values; unticked checkboxes and empty fields are simply missing from $_POST
$in=function (string $key): string { return (string)($_POST[$key] ?? ''); };
switch (count($_POST)){
	case 0:
	break;
	default:
		if($in('chatname')==='' || $in('passwort1')==='' || $in('passwort2')==='' || $in('nickname')===''){
			$notice="<p class='error_text'>Es wurden nicht alle notwendigen Felder ausgefüllt!</p>";
			break;
		}
		// The chat name alone or the chat's address (Accounts::parseChat); only the name is stored
		$chat=Accounts::parseChat($in('chatname'));
		if (!preg_match('/^[1-4]$/', $in('chatserver')) || $chat===null){
			$notice="<p class='error_text'>Der Chat konnte nicht gefunden werden! Gib nur den Namen deines Chats ein, z.B. <em>meinchat</em> für https://server1.webkicks.de/meinchat/.</p>";
			break;
		}
		if ($chat['server']!==null && $chat['server']!==(int)$in('chatserver')){
			$notice="<p class='error_text'>Die Adresse gehört zu Server ".$chat['server'].", ausgewählt ist aber Server ".(int)$in('chatserver')."!</p>";
			break;
		}
		$chatname=$chat['name'];
		$lp=file("http://server".$in('chatserver').".webkicks.de/".$chatname);
		if (!$lp){
			$notice="<p class='error_text'>Der Chat konnte nicht gefunden werden!</p>";
			break;
		}
		if ($in('passwort1')!==$in('passwort2')){
			$notice="<p class='error_text'>Die beiden Passwörter sind nicht identisch!</p>";
			break;
		}
		if (mb_strlen($in('passwort1'))<Password::MIN_LENGTH){
			$notice="<p class='error_text'>Das Passwort muss mindestens ".Password::MIN_LENGTH." Zeichen lang sein!</p>";
			break;
		}
		if (mb_strlen($in('nickname'))>20){
			$notice="<p class='error_text'>Der Nickname darf höchstens 20 Zeichen lang sein!</p>";
			break;
		}
		if (mb_strlen($in('email'))>100){
			$notice="<p class='error_text'>Die eMail-Addresse darf höchstens 100 Zeichen lang sein!</p>";
			break;
		}
		if ($in('email')!=='' && preg_match("/^[0-9a-zA-Z_\.\+\-]+@[0-9A-Za-z_\.\-]+\.[a-zA-Z]{2,4}$/i",$in('email'))!=1){
			$notice="<p class='error_text'>Die eMail-Addresse hat kein gültiges Format!</p>";
			break;
		}
/*
		if (preg_match("/(hotmail\.de|hotmail\.com|live\.com|outlook\.com|msn\.com)$/", $in('email'))==1){
                        $notice.='<div class="note error">Derzeit werden hotmail.de, hotmail.com, live.com, msn.com und outlook.com nicht unterstützt</div>';
			break;
                }
*/
		if (Accounts::nickExists($in('nickname'))){
			$notice="<p class='error_text'>Der Nickname ist bereits vergeben!</p>";
			break;
		}
		if (Accounts::mailInUse($in('email'))){
			$notice="<p class='error_text'>Diese eMail-Addresse wird bereits verwendet!</p>";
			break;
		}
		if (Accounts::chatExists($in('chatserver'),$chatname)){
			$notice="<p class='error_text'>Für diesen Chat existiert bereits ein Eintrag!</p>";
			break;
		}
		if ($in('agb')!=="ack"){
			$notice="<p class='error_text'>Du musst die Nutzungsbedingen akzeptieren!</p>";
			break;
		}
		Database::transaction(function () use ($in, $chatname) {
			Database::query("INSERT INTO `userData` (`u_server`,`u_chat`,`u_pass`,`u_mail`,`u_time`,`u_nick`,`u_desc`,`u_embed_key`) VALUES (?,?,?,?,?,?,'',?)", [$in('chatserver'), $chatname, Password::hash($in('passwort1')), $in('email'), time(), $in('nickname'), Embed::key($in('nickname'), $in('chatserver'), $chatname)]);
			Database::query("UPDATE `stats` SET `s_chats`=s_chats+1 WHERE `s_server`=?", [$in('chatserver')]);
		});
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
                        <td class="description">Du brauchst einen Nicknamen, um dich bei uns einloggen zu können.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="chatserver">Chatserver<span style="color:#F00;">*</span>:</label></td>
                        <td class="inputs" valign="top"><select size="1" id="chatserver" name="chatserver"><option value="1" selected="selected" >Server 1</option><option value="2">Server 2</option><option value="3">Server 3</option><option value="4">Server 4</option></select></td>
                        <td class="description">Wähle den Server auf dem dein Chat registriert ist.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="chatname2">Chatname<span style="color:#F00;">*</span>:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="chatname" value="" id="chatname2" maxlength="100" /></td>
                        <td class="description">Wie heißt dein Chat? (http://serverX.webkicks.de/<b style="color:#F00;">CID</b>)</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="passwort1">Passwort:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="passwort1" value="" id="passwort1" minlength="<?=Password::MIN_LENGTH?>" autocomplete="new-password" /></td>
                        <td class="description">Wähle ein möglichst sicheres Passwort, denn du bist für alles verantwortlich, was mit deinem Account passiert.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="passwort2">Passwort bestätigen:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="passwort2" value="" id="passwort2" minlength="<?=Password::MIN_LENGTH?>" autocomplete="new-password" /></td>
                        <td class="description">Um sicher zu gehen, dass du dich nicht vertippt hast, gebe dein Passwort erneut ein.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="email">E-Mail-Addresse (optional):</label></td>
                        <td class="inputs" valign="top"><input type="text" name="email" value="" id="email" maxlength="100" /></td>
                        <td class="description">Solltest du dein Passwort vergessen kannst du ein neues anfordern.</td>
                    </tr>
                </table>
                <br />
            <p><strong>WICHTIG:</strong> Die mit einem &quot;<span style="color:#F00;font-weight:bold;">*</span>&quot; gekennzeichneten Felder kannst du später nicht mehr ändern! Kontrolliere deine Eingaben also sorgfältig.</p>
            <p>Solltest du keine E-Mail-Adresse angeben und dein Passwort vergessen ist kein Zugriff auf die Statistiken mehr möglich!</p>
            <br />
            <p><input value="ack" name="agb" id="agb" type="checkbox" /> <label for="agb" style="font-weight: normal;">Ich versichere, dass ich die <a href="/nutzungsbedingungen" target="_blank">Nutzungsbedingungen</a> und die <a href="/datenschutz" target="_blank">Angaben zum Datenschutz</a> gelesen, verstanden und akzeptiert habe.</label></p>
            <br />
            <p class="center"><button type="submit" name="ok"><img src="style/images/check.png" alt=""/>&nbsp;Ja, ich möchte mich anmelden.</button>&nbsp;&nbsp;&nbsp;</p>
            </form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
