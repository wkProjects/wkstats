<?php
error_reporting(0);
require("_header.inc.php");
if (!$_SESSION['angemeldet']){
	require("_notloggedin.inc.php");
	require("_sidebar.inc.php"); 
	require("_footer.inc.php");
	die();
}
$stylelist = "";
$resultData=dbquery("SELECT userData.u_id,u_pass,u_mail,u_style,u_invisible,u_banner,u_page,u_title,u_name,u_desc FROM `userData` JOIN `userProfiles` ON (userData.u_id=userProfiles.u_id) WHERE userData.u_id={$_SESSION['u_id']}");
$data=dbarray($resultData);
$notice=[
"diffpass" => "<p class='error_text'>Die Passw&ouml;rter sind nicht identisch!</p>",
"invmail" => "<p class='error_text'>Deine E-Mail-Addresse hat kein gültiges Format!</p>",
"invlogin" => "<p class='error_text'>Die Loginseiten-URL konnte nicht gefunden werden.</p>",
"invpass" => "<p class='error_text'>Das angegebene Passwort ist falsch.</p>",
"invbext" => "<p class='error_text'>Ung&uuml;ltige Dateiendung!</p>",
"invburl" => "<p class='error_text'>Banner-URL nicht erreichbar!</p>",
"invbsize" => "<p class='error_text'>Der Banner ist zu gro&szlig;!</p>",
"reserr" => "<p class='error_text'>Fehler beim L&ouml;schen der Statistiken!</p>",
"delerr" => "<p class='error_text'>Beim L&ouml;schen ist ein Fehler aufgetreten!</p>",
"dblmail" => "<p class='error_text'>Diese eMail-Addresse wird bereits verwendet!</p>",
"dberr" => "<p class='error_text'>Beim Eintragen in die Datenbank ist ein Fehler aufgetreten!</p>",
"success" => "<p class='ok_text' style=\"margin-bottom: 10px;\">Neue Daten gespeichert!</p>",
];
switch (count($_POST)){
	case 0:
	break;
	default:
	$notice;
	$pw=$data['u_pass'];

	if (!password_verify($_POST['verify'],$pw)){
		redirect(URL."ucp/invpass");
		break;
	}
	//Neue Passwörter ungleich/nicht gesendet
	if ($_POST['newpass1']!=$_POST['newpass2']){
		redirect(URL."ucp/diffpass");
	}else{
		if (!$_POST['newpass1'] && !$_POST['newpass2']){
			$newpass=$pw;
		}else{
			$newpass=cryptpw($_POST['newpass1']);
		}
	}

	if (strlen($_POST['email']) === 0){
		$mail = "";
	} else {
		if (preg_match("/^[\w\-_.]+@[\w._\-]+\.[a-zA-Z]{2,4}$/i",$_POST['email'])==1){
			$mail=$_POST['email'];
		} else {
			redirect(URL."ucp/invmail");
		}
	}

	//Loginseite?
	if (!$_POST['custom']){
		$url="";
	}else{
		$lp=file($_POST['custom']);
		if (!$lp){
			redirect(URL."ucp/invlogin");
		}else{
			$url=strip_tags($_POST['custom']);
		}
	}

	//Banner?
	if (!$_POST['bild']){
		$banner="";
	}else{
		$b=checkbanner($_POST['bild']);
		if ($b=="ext"){
			redirect(URL."ucp/invbext");
		}elseif ($b=="url"){
			redirect(URL."ucp/invburl");
		}elseif ($b=="size"){
			redirect(URL."ucp/invbsize");
		}else{
			$banner=$_POST['bild'];
		}
	}

	//Reset?
	if ($_POST['reset1']==1 && $_POST['reset2']==1 && $_POST['reset3']==1){
		$update1=dbquery("UPDATE `userLogins` SET `u_logins`=0,`u_rlogins`=0,`u_glogins`=0,`u_tlogins`=0,`u_trlogins`=0,`u_tglogins`=0 WHERE `u_id`={$_SESSION['u_id']}");
		$update2=dbquery("UPDATE `userData` SET `u_time`=".time()." WHERE `u_id`={$_SESSION['u_id']}");
		$update3=dbquery("UPDATE `logins` SET `l_u_id`=0,`l_cid`='',`l_ip`='',`l_user`='' WHERE `l_u_id`={$_SESSION['u_id']}");
		if (!$update1 || !$update2 || !$update3){
			redirect(URL."ucp/reserr");
		}
	}

	//Löschen?
	if ($_POST['del1']==1 && $_POST['del2']==1 && $_POST['del3']==1){
		$res1=dbquery("DELETE FROM `userData` WHERE `u_id`={$_SESSION['u_id']}");
		$res2=dbquery("DELETE FROM `userLogins` WHERE `u_id`={$_SESSION['u_id']}");
		$res3=dbquery("DELETE FROM `userProfiles` WHERE `u_id`={$_SESSION['u_id']}");
		$res4=dbquery("UPDATE `logins` SET `l_u_id`=0,`l_cid`='',`l_ip`='',`l_user`='' WHERE `l_u_id`={$_SESSION['u_id']}");
		if ($res1 && $res2 && $res3 && $res4){
			unset($_SESSION);
			session_destroy();
			echo "<script language='JavaScript' type='text/javascript'>alert('Loeschung erfolgreich!');</script>";
			redirect(URL);
		}else{
			redirect(URL."ucp/delerr");
			break;
		}
	}

	//Toplistenanzeige
	$showtl=($_POST['invisible']==1)?1:0;

	//Dann hau rein ;)
	if ($data['u_mail'] != $_POST['email'] && checkmail($mail)){
		redirect(URL."ucp/dblmail");
	}
	$entry=dbquery("UPDATE `userData` SET `u_pass`='".$newpass."',`u_mail`='".$mail."',`u_invisible`=$showtl,`u_style`='".dbescape($_POST['style'])."' WHERE `u_id`={$_SESSION['u_id']}");
	$entry2=dbquery("UPDATE `userProfiles` SET `u_page`='".htmlentities($url)."',`u_banner`='".$banner."',`u_title`='".dbescape(strip_tags($_POST['title']))."',`u_name`='".dbescape($_POST['cname'])."',`u_desc`='".dbescape(strip_tags($_POST['desc']))."' WHERE `u_id`={$_SESSION['u_id']}");

	if (!$entry || !$entry2){
		redirect(URL."ucp/dberr");
	}else{
		redirect(URL."ucp/success");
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
            <p>Passe WKstats.de deinen pers&ouml;nlichen Bed&uuml;rfnissen an, &auml;ndere die Details deines Chats oder setze deine Statistik zur&uuml;ck. Klick dazu einfach die entsprechenden Links an!</p>
            <br />
            <form method="post">
                <?=array_key_exists('note', $_GET) ? $notice[$_GET['note']] : ""?>
				<a href="#" onclick="segment('password');return false;" id="passwordlink">Daten</a><br />
				<div id="password" style="display:none;">
				<table class="ucp">
					<tr class="hover tab2">
                        <td class="names" valign="top"><label for="mail">Email:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="email" value="<?=$data["u_mail"];?>" id="mail" /></td>
                        <td class="description">Wenn du deine eMail-Addresse &auml;ndern m&ouml;chtest, musst du dich anschlie&szlig;end neu freischalten.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="newpass1">Neues Passwort:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="newpass1" value="" id="newpass1" /></td>
                        <td class="description">Wenn du dein Passwort &auml;ndern m&ouml;chtest, gebe hier bitte dein neues ein.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names"><label for="newpass2">Passwort best&auml;tigen:</label></td>
                        <td class="inputs"><input type="password" name="newpass2" value="" id="newpass2" /></td>
                        <td class="description">Um sicher zu sein das du dich nicht vertippt hast, best&auml;tige dein Passwort bitte erneut.</td>
                    </tr>
				</table>
				</div>
               	<a href="#" onclick="segment('profile');return false;" id="profilelink">Profileinstellungen</a><br />
				<div id="profile" style="display:none;">
              	<table class="ucp">
					<tr class="hover tab2" id="profile">
                        <td class="names" valign="top"><label for="custom">Eigene Loginseite:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="custom" value="<?=$data["u_page"];?>" id="custom" /></td>
                        <td class="description">Auf diese Seite leitet dein Link in der Topliste, falls du deinen Chat dort anzeigen l&auml;sst. Ansonsten wird die WK-Loginseite genommen.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="title">Chat-Titel:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="title" value="<?=$data["u_title"];?>" id="title" /></td>
                        <td class="description">Der Chat-Titel wird unter deinem Eintrag in der Topliste angezeigt.</td>
                    </tr>
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="cname">Chat-Name:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="cname" value="<?=$data["u_name"];?>" id="cname" maxlength="12"/></td>
                        <td class="description">Dein Chatname wird auf den Statistik- und Verlaufsgraphiken f&uuml;r deine Homepage angezeigt.</td>
                    </tr>
<!--
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="bild">Banner:</label></td>
                        <td class="inputs" valign="top"><input type="text" name="bild" value="<?=$data["u_banner"];?>" id="bild" /></td>
                        <td class="description">Du kannst in der Topliste einen Banner von dir anzeigen. Erlaubte Endungen: jpg,gif,png; Maximale Gr&ouml;&szlig;e: 468*60px</td>
                    </tr>
-->
                    <tr class="hover tab2">
                        <td class="names" valign="top"><label for="desc">Beschreibung:</label></td>
                        <td class="inputs" valign="top"><textarea name="desc" id="desc" onkeyup="return imposeMaxLength(this, 500);"><?=$data['u_desc'];?></textarea></td>
                        <td class="description">Du hast hier die M&ouml;glichkeit, deinen Chat zu beschreiben. Wird noch nicht verwendet!<br /><br />Noch &uuml;brig: <span style="font-weigth:bold;" id='counter'><?=500-strlen($data['u_desc']);?></span> Zeichen!</td>
                    </tr>
				</table>
				</div>
				<a href="#" onclick="segment('personal');return false;" id="personallink">Pers&ouml;nliche Einstellungen</a><br />
				<div id="personal" style="display:none;">
				<table class="ucp">
					<tr class="hover tab2">
                        <td class="names" valign="top"><label for="invisible">Unsichtbar:</label></td>
                        <td class="inputs" valign="top"><input type="checkbox" name="invisible" value="1" id="invisible" <?=($data["u_invisible"]==1)?"checked='checked'":"";?> /></td>
                        <td class="description">Wenn du nicht m&ouml;chtest, dass dein Chat in der Topliste erscheint oder über die Suche gefunden werden kann, aktiviere diesen Haken.</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names" valign="top"><label for="design">Design:</label></td>
                        <td class="inputs" valign="top">
                            <select name="style">
				            <?php
							$i=0;
				            foreach (STYLENAMES AS $style){
					        $selected=($style === STYLENAMES[$data['u_style']])?"selected='selected'":"";
					        $stylelist .= "<option value=\"$i\" $selected>$style</option>";
				            $i++;
							}
							echo $stylelist;
				            ?>
			                </select>
                        </td>
                        <td class="description">Wir bieten dir die M&ouml;glichkeit, die Seite deinem individuellen Style anzupassen.</td>
                    </tr>
				</table>
				</div>
				<a href="#" onclick="segment('membership');return false;" id="membershiplink">Mitgliedschaft</a><br />
				<div id="membership" style="display:none;">
				<table class="ucp">
					<tr class="hover tab2">
                        <td class="names" valign="top"><label>Statistiken zur&uuml;cksetzen:</label></td>
                        <td style="text-align:center;width:200px;"><input type="checkbox" class="cb" name="reset1" value="1" /><input type="checkbox" class="cb" name="reset2" value="1" /><input type="checkbox" class="cb" name="reset3" value="1" /></span></td>
                        <td class="description">Wenn du deine Statistik zur&uuml;cksetzen m&ouml;chtest, aktiviere die drei Boxen. Wir k&ouml;nnen dies nicht mehr r&uuml;ckg&auml;ngig machen!</td>
                    </tr>
                    <tr class="hover tab1">
                        <td class="names"><label for="delete">Mitgliedschaft beenden:</label></td>
                        <td style="text-align:center;width:200px;"><input type="checkbox" class="cb" name="del1" value="1" /><input type="checkbox" class="cb" name="del2" value="1" /><input type="checkbox" class="cb" name="del3" value="1" /></td>
                        <td class="description">Um dein Konto zu l&ouml;schen, aktiviere die drei Boxen. Auch dies k&ouml;nnen wir nicht r&uuml;ckg&auml;ngig machen!</td>
                    </tr>
				</table>
				</div>
				<table class="ucp">
                    <tr class="hover tab1 pflicht">
                        <td class="names" valign="top"><label for="password">Altes Passwort:</label></td>
                        <td class="inputs" valign="top"><input type="password" name="verify" value="" id="password" /></td>
                        <td class="description">Damit deine Einstellungen wirksam werden, musst du sie mit deinem Passwort best&auml;tigen.</td>
                    </tr>
                </table>
                <p class="center" style="margin-top: 10px;">&nbsp; &nbsp; &nbsp;<button type="submit"><img src="style/images/check.png" alt=""/>&nbsp;Ja, ich m&ouml;chte meine Daten &auml;ndern.</button></p>
            </form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>

</div>

<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
