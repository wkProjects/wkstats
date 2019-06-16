<?php
require("_header.inc.php");
switch (count($_POST)){
	case 0:
	break;
	default:
		$result_pw=dbquery("SELECT `u_id`,`u_mail` FROM `userData` WHERE `u_nick`='".dbescape($_POST['u_nick'])."' OR (`u_mail` != '' AND `u_mail`='".dbescape($_POST['u_mail'])."')");
		if (dbrows($result_pw)!=1){
			$notice="<p class='error_text'>Dieser User existiert nicht oder hat keine E-Mail-Adresse hinterlegt!</p>";
			break;
		}
		$data_pw=dbarray($result_pw);
		$newpass=random_str(20);
		$newpw=dbquery("UPDATE `userData` SET `u_pass`='".cryptpw($newpass)."' WHERE `u_id`={$data_pw['u_id']}");
		if (!$newpw){
			$notice="<p class='error_text'>Es ist ein Fehler in der Datenbank aufgetreten. Wende dich an den Support.</p>";
			break;
		}
		$betreff = "Dein neues Passwort";
		$nachricht = "Du hast auf ".URL." ein neues Passwort angefordert. Dieses lautet \n\n \"$newpass\". \n\nMit diesem kannst du dich nun einloggen.";
		$headers = "From: support@wkstats.de";
		$sent=sendMail($data_pw['u_mail'], $betreff, $nachricht);
		if (!$sent){
			$notice="<p class='error_text'>Beim Mailversand ist ein Fehler aufgetreten. Wende dich an den Support.</p>";
			break;
		}
		$notice="<p class='ok_text'>Es hat alles geklappt! Rufe nun deine Mails ab.</p>";
		unset($_SESSION);
		session_destroy();
		break;
}

?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Passwort vergessen</h3>
			<?=$notice;?>
			<form method="post" action="/passwort">
<p>Wenn du dein Passwort vergessen haben solltest, kannst du dir hier ein neues zuschicken lassen. F&uuml;lle dazu einfach <em>eins der beiden</em> Felder aus.</p>
<br />
<p><strong>Um diese Funktion nutzen zu k&ouml;nnen m&uuml;sst ihr eine E-Mail-Adresse f&uuml;r euren Account hinterlegt haben.</strong></p>
<br />
<table cellpadding="1" cellspacing="3" id="ucp">
	<tr class="hover_tab">
        <td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="name">Dein Benutzername:</label></td>
        <td width="150px;" valign="top"><input type="text" name="u_nick" value="" id="name" /></td>
<!--        <td valign="top"><small>Wir ben&ouml;tigen deinen Usernamen, um dir ein neues Passwort zusenden zu k&ouml;nnen.</small></td>-->
    </tr>
	<tr class="hover_tab">
        <td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="mail">Deine E-Mail:</label></td>
        <td width="150px;" valign="top"><input type="text" name="u_mail" value="" id="mail" /></td>
<!--        <td valign="top"><small>Gib hier die E-Mail-Addresse an, die du bei uns eingetragen hast.</b></small></td>-->
    </tr>
</table>

<p class="center_text"><button type="submit" name="ok"><img src="style/images/check.png" alt=""/>&nbsp;Passwort zusenden</button></p>

</form>
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
