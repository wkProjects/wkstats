<?php
use WkStats\Accounts;
use WkStats\Database;
use WkStats\Password;
use WkStats\Style;
use WkStats\Url;

require("_header.inc.php");
if (empty($_SESSION['angemeldet'])){
	require("_notloggedin.inc.php");
	require("_sidebar.inc.php"); 
	require("_footer.inc.php");
	die();
}
$stylelist = "";
$resultData=Database::query("SELECT u_id,u_pass,u_mail,u_style,u_invisible,u_page,u_title,u_name,u_desc FROM `userData` WHERE u_id=?", [$_SESSION['u_id']]);
$data=Database::fetch($resultData);
$notice=[
"diffpass" => "<p class='error_text'>Die Passwörter sind nicht identisch!</p>",
"shortpass" => "<p class='error_text'>Das neue Passwort muss mindestens ".Password::MIN_LENGTH." Zeichen lang sein!</p>",
"invmail" => "<p class='error_text'>Deine E-Mail-Addresse hat kein gültiges Format!</p>",
"invlogin" => "<p class='error_text'>Die Loginseiten-URL ist ungültig. Sie muss mit http:// oder https:// beginnen.</p>",
"toolong" => "<p class='error_text'>Eine Eingabe ist zu lang! Erlaubt sind: E-Mail-Adresse 100, Loginseite 200, Chat-Titel 100, Chat-Name 12 und Beschreibung 500 Zeichen.</p>",
"invpass" => "<p class='error_text'>Das angegebene Passwort ist falsch.</p>",
"reserr" => "<p class='error_text'>Fehler beim Löschen der Statistiken!</p>",
"delerr" => "<p class='error_text'>Beim Löschen ist ein Fehler aufgetreten!</p>",
"dblmail" => "<p class='error_text'>Diese eMail-Addresse wird bereits verwendet!</p>",
"dberr" => "<p class='error_text'>Beim Eintragen in die Datenbank ist ein Fehler aufgetreten!</p>",
"success" => "<p class='ok_text' style=\"margin-bottom: 10px;\">Neue Daten gespeichert!</p>",
];
// Form values; unticked checkboxes and empty fields are simply missing from $_POST
$in=function (string $key): string { return (string)($_POST[$key] ?? ''); };
switch (count($_POST)){
	case 0:
	break;
	default:
	$pw=$data['u_pass'];

	if (!password_verify($in('verify'),$pw)){
		Url::redirect(URL."ucp/invpass");
		break;
	}
	//Neue Passwörter ungleich/nicht gesendet
	if ($in('newpass1')!==$in('newpass2')){
		Url::redirect(URL."ucp/diffpass");
	}else{
		if ($in('newpass1')===''){
			$newpass=$pw;
		}elseif (mb_strlen($in('newpass1'))<Password::MIN_LENGTH){
			Url::redirect(URL."ucp/shortpass");
		}else{
			$newpass=Password::hash($in('newpass1'));
		}
	}

	if ($in('email') === ''){
		$mail = "";
	} elseif (mb_strlen($in('email'))>100){
		Url::redirect(URL."ucp/toolong");
	} else {
		if (preg_match("/^[\w\-_.]+@[\w._\-]+\.[a-zA-Z]{2,4}$/i",$in('email'))==1){
			$mail=$in('email');
		} else {
			Url::redirect(URL."ucp/invmail");
		}
	}

	//Loginseite?
	if ($in('custom')===''){
		$url="";
	}else{
		// Only checked for a valid http(s) address; the server doesn't load user-supplied URLs
		$url=Url::safe($in('custom'));
		if ($url===""){
			Url::redirect(URL."ucp/invlogin");
		}
		if (mb_strlen($url)>200){
			Url::redirect(URL."ucp/toolong");
		}
	}

	//Profilfelder (Längen wie in der Datenbank bzw. im Formular)
	$title=strip_tags($in('title'));
	$cname=$in('cname');
	$desc=strip_tags($in('desc'));
	if (mb_strlen($title)>100 || mb_strlen($cname)>12 || mb_strlen($desc)>500){
		Url::redirect(URL."ucp/toolong");
	}

	//Reset?
	if ($in('reset1')==='1' && $in('reset2')==='1' && $in('reset3')==='1'){
		$update2=Database::query("UPDATE `userData` SET `u_time`=? WHERE `u_id`=?", [time(), $_SESSION['u_id']]);
		$update3=Database::query("UPDATE `logins` SET `l_u_id`=0,`l_cid`='',`l_ip`='',`l_user`='' WHERE `l_u_id`=?", [$_SESSION['u_id']]);
		if (!$update2 || !$update3){
			Url::redirect(URL."ucp/reserr");
		}
	}

	//Löschen?
	if ($in('del1')==='1' && $in('del2')==='1' && $in('del3')==='1'){
		$res1=Database::query("DELETE FROM `userData` WHERE `u_id`=?", [$_SESSION['u_id']]);
		$res4=Database::query("UPDATE `logins` SET `l_u_id`=0,`l_cid`='',`l_ip`='',`l_user`='' WHERE `l_u_id`=?", [$_SESSION['u_id']]);
		if ($res1 && $res4){
			unset($_SESSION);
			session_destroy();
			echo "<meta http-equiv=\"refresh\" content=\"3;url=".htmlspecialchars(URL)."\" /><p>Löschung erfolgreich! Du wirst gleich weitergeleitet.</p>";
			exit;
		}else{
			Url::redirect(URL."ucp/delerr");
			break;
		}
	}

	//Design (only existing styles)
	$style=array_key_exists((int)$in('style'), Style::NAMES) ? (int)$in('style') : (int)$data['u_style'];

	//Toplistenanzeige
	$showtl=($in('invisible')==='1')?1:0;

	//Dann hau rein ;)
	if ($data['u_mail'] != $in('email') && Accounts::mailInUse($mail)){
		Url::redirect(URL."ucp/dblmail");
	}
	$entry=Database::query("UPDATE `userData` SET `u_pass`=?,`u_mail`=?,`u_invisible`=?,`u_style`=?,`u_page`=?,`u_title`=?,`u_name`=?,`u_desc`=? WHERE `u_id`=?", [$newpass, $mail, $showtl, $style, $url, $title, $cname, $desc, $_SESSION['u_id']]);

	if (!$entry){
		Url::redirect(URL."ucp/dberr");
	}else{
		Url::redirect(URL."ucp/success");
	}
	break;
}
?>
<script src="scripts/ucp.js" language="JavaScript" type="text/javascript"></script>
<div id="content">
<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
            <h3>Meine Daten bearbeiten</h3>
            <p>Passe WKstats.de deinen persönlichen Bedürfnissen an, ändere die Details deines Chats oder setze deine Statistik zurück. Klick dazu einfach die entsprechenden Links an!</p>
            <br />
            <form method="post">
                <?=$notice[$_GET['note'] ?? ''] ?? ""?>
				<a href="#" data-segment="password" id="passwordlink">Daten</a><br />
				<div id="password" style="display:none;">
				<table class="ucp">
					<tr class="hover tab2">
                        <td class="names" valign="top"><label for="mail">Email:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="email" value="<?=e($data["u_mail"]);?>" id="mail" maxlength="100" /></td>
                        <td class="description">Wenn du deine eMail-Addresse ändern möchtest, musst du dich anschließend neu freischalten.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="newpass1">Neues Passwort:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="newpass1" value="" id="newpass1" minlength="<?=Password::MIN_LENGTH?>" autocomplete="new-password" /></td>
                        <td class="description">Wenn du dein Passwort ändern möchtest, gebe hier bitte dein neues ein.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names"><label for="newpass2">Passwort bestätigen:</label></td>
                        <td class="inputs"><input type="password" name="newpass2" value="" id="newpass2" minlength="<?=Password::MIN_LENGTH?>" autocomplete="new-password" /></td>
                        <td class="description">Um sicher zu sein das du dich nicht vertippt hast, bestätige dein Passwort bitte erneut.</td>
                    </tr>
				</table>
				</div>
               	<a href="#" data-segment="profile" id="profilelink">Profileinstellungen</a><br />
				<div id="profile" style="display:none;">
              	<table class="ucp">
					<tr class="hover tab2" id="profile">
                        <td class="names" valign="top"><label for="custom">Eigene Loginseite:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="custom" value="<?=e($data["u_page"]);?>" id="custom" maxlength="200" /></td>
                        <td class="description">Auf diese Seite leitet dein Link in der Topliste, falls du deinen Chat dort anzeigen lässt. Ansonsten wird die WK-Loginseite genommen.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="title">Chat-Titel:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="title" value="<?=e($data["u_title"]);?>" id="title" maxlength="100" /></td>
                        <td class="description">Der Chat-Titel wird unter deinem Eintrag in der Topliste angezeigt.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="cname">Chat-Name:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="cname" value="<?=e($data["u_name"]);?>" id="cname" maxlength="12"/></td>
                        <td class="description">Dein Chatname wird auf den Statistik- und Verlaufsgraphiken für deine Homepage angezeigt.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="desc">Beschreibung:</label></td>
                        <td class="inputs" valign="top"><textarea name="desc" id="desc" maxlength="500" data-maxlength="500"><?=e($data['u_desc']);?></textarea></td>
                        <td class="description">Du hast hier die Möglichkeit, deinen Chat zu beschreiben. Wird noch nicht verwendet!<br /><br />Noch übrig: <span style="font-weigth:bold;" id='counter'><?=max(0, 500-mb_strlen((string)$data['u_desc']));?></span> Zeichen!</td>
                    </tr>
				</table>
				</div>
				<a href="#" data-segment="personal" id="personallink">Persönliche Einstellungen</a><br />
				<div id="personal" style="display:none;">
				<table class="ucp">
					<tr class="hover tab2">
                        <td class="names" valign="top"><label for="invisible">Unsichtbar:</label></td>
                        <td class="inputs" valign="top"><input type="checkbox" name="invisible" value="1" id="invisible" <?=($data["u_invisible"]==1)?"checked='checked'":"";?> /></td>
                        <td class="description">Wenn du nicht möchtest, dass dein Chat in der Topliste erscheint oder über die Suche gefunden werden kann, aktiviere diesen Haken.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="design">Design:</label></td>
                        <td class="inputs" valign="top">
                            <select name="style">
				            <?php
							$i=0;
				            foreach (Style::NAMES AS $style){
					        $selected=($i === (int)$data['u_style'])?"selected='selected'":"";
					        $stylelist .= "<option value=\"$i\" $selected>$style</option>";
				            $i++;
							}
							echo $stylelist;
				            ?>
			                </select>
                        </td>
                        <td class="description">Wir bieten dir die Möglichkeit, die Seite deinem individuellen Style anzupassen.</td>
                    </tr>
				</table>
				</div>
				<a href="#" data-segment="membership" id="membershiplink">Mitgliedschaft</a><br />
				<div id="membership" style="display:none;">
				<table class="ucp">
					<tr class="hover tab2">
                        <td class="names" valign="top"><label>Statistiken zurücksetzen:</label></td>
                        <td style="text-align:center;width:200px;"><input type="checkbox" class="cb" name="reset1" value="1" /><input type="checkbox" class="cb" name="reset2" value="1" /><input type="checkbox" class="cb" name="reset3" value="1" /></span></td>
                        <td class="description">Wenn du deine Statistik zurücksetzen möchtest, aktiviere die drei Boxen. Wir können dies nicht mehr rückgängig machen!</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names"><label for="delete">Mitgliedschaft beenden:</label></td>
                        <td style="text-align:center;width:200px;"><input type="checkbox" class="cb" name="del1" value="1" /><input type="checkbox" class="cb" name="del2" value="1" /><input type="checkbox" class="cb" name="del3" value="1" /></td>
                        <td class="description">Um dein Konto zu löschen, aktiviere die drei Boxen. Auch dies können wir nicht rückgängig machen!</td>
                    </tr>
				</table>
				</div>
				<table class="ucp">
                    <tr class="hover tab1 pflicht">
                        <td class="names" valign="top"><label for="password">Altes Passwort:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="verify" value="" id="password" /></td>
                        <td class="description">Damit deine Einstellungen wirksam werden, musst du sie mit deinem Passwort bestätigen.</td>
                    </tr>
                </table>
                <p class="center" style="margin-top: 10px;">&nbsp; &nbsp; &nbsp;<button type="submit"><img src="style/images/check.png" alt=""/>&nbsp;Ja, ich möchte meine Daten ändern.</button></p>
            </form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>

</div>

<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
