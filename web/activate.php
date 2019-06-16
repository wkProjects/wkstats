<?php 
require("_header.inc.php");
$code=(!empty($_GET['c']))?$_GET['c']:md5("");
$result_user=dbquery("SELECT `u_id` FROM `userData` WHERE (MD5(CONCAT_WS('%',`u_server`,`u_chat`,`u_mail`))='".dbescape($_GET['c'])."')");
if (dbrows($result_user)!=1){
	$content="<div class=\"error\"><h3>Fehler!</h3><p>Es ist ein Fehler aufgetreten, bitte wende dich an den Support.</p></div>";
}else{
	$active=dbquery("UPDATE `userData` SET `u_aktiv`=1 WHERE (MD5(CONCAT_WS('%',`u_server`,`u_chat`,`u_mail`))='".dbescape($_GET['c'])."')");
	if ($active){
		$content="<div class=\"alright\"><h3>Erfolgreich!</h3><p>Deine Freischaltung war erfolgreich! Du kannst dich nun mit deinem Namen und deinem Passwort einloggen.</p></div>";
	}else{
		$content="<div class=\"error\"><h3>Fehler!</h3><p>Es ist ein Fehler aufgetreten, bitte wende dich an den Support.</p></div>";
	}
}
?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<?=$content;?>
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>

