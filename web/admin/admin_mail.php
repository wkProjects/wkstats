<?php
require("../_header.inc.php");
if ($_SESSION['u_admin']!=1){
	require(BASE."_notadmin.inc.php");
	require(BASE."_sidebar.inc.php"); 
	require(BASE."_footer.inc.php");
	die();
}
switch (count($_POST)){
	case 0:
	break;
	default:
		if (empty($_POST['topic'])){
			$notice="<p class='error_text'>Bitte gib einen Betreff an!</p>";
			break;
		}
		if (empty($_POST['content'])){
			$notice="<p class='error_text'>Bitte gib eine Nachricht ein!</p>";
			break;
		}
		$recipients=array();
		$result=dbquery("SELECT `u_mail` FROM `userData`");
		while ($data=dbarray($result)){
			$recipients[]=$data['u_mail'];
		}
		$bcc=implode(",",$recipients);
		$empfaenger = 'support@wkstats.de';
		$header = "From: support@wkstats.de" . "\r\n" .	"Bcc: $bcc" . "\r\n";
		$mail=mail($empfaenger, $_POST['topic'], wordwrap($_POST['content'], 70), $header);
		if (!$mail){
			$notice="<p class='error_text'>Beim Mailversand ist ein Fehler aufgetreten!</p>";
			break;
		}
		$notice="<p class='ok_text'>Die Mail wurde erfolgreich versendet!</p>";
	break;
}
?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Newsletter versenden</h3>
			<?=$notice;?>
			<form name="newsform" method="post" action="/admin/mail">
                <label for="topic">Betreff:</label><br />
                <input type="text" value="" name="topic" id="topic" class="input_gb" /><br /><br />
            
                <label for="entry">Nachricht:</label><br />
                <textarea cols="80" rows="10" name="content" class="gb" id="entry"></textarea>
            
                <p class="center"><button type="submit"><img src="style/images/check.png" alt="" /> Absenden</button></p>
			</form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require(BASE."_sidebar.inc.php"); require(BASE."_footer.inc.php"); ?>
