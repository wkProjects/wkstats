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
			$notice="<p class='error_text'>Bitte gib einen Titel an!</p>";
			break;
		}
		if (empty($_POST['content'])){
			$notice="<p class='error_text'>Bitte gib eine Nachricht ein!</p>";
			break;
		}
		$entry=dbquery("INSERT INTO `news` (`n_author`,`n_title`,`n_content`,`n_time`) VALUES ({$_SESSION['u_id']},'".dbescape($_POST['topic'])."','".dbescape($_POST['content'])."',".time().")");
		if (!$entry){
			$notice="<p class='error_text'>Beim Datenbankeintrag ist ein Fehler aufgetreten!</p>";
			break;
		}
		redirect(URL,true);
	break;
}
?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>News hinzuf&uuml;gen</h3>
			<?=$notice;?>
			<form name="newsform" method="post" action="news/admin">
                <label for="topic">Titel:</label><br />
                <input type="text" value="" name="topic" id="topic" class="input_gb" /><br /><br />
            
                <label for="entry">Eintrag:</label><br />
                <textarea cols="80" rows="10" name="content" class="gb" id="entry"></textarea>
            
                <p class="center"><button type="submit"><img src="style/images/check.png" alt="" /> Eintragen</button></p>
			</form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require(BASE."_sidebar.inc.php"); require(BASE."_footer.inc.php"); ?>
