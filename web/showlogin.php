<?php
require("_header.inc.php");
?>
<script language="JavaScript" type="text/javascript" src="scripts/showlogin.php"></script>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<form name="form" method="post" action="#" onsubmit="refresh_login(document.getElementById('lid').value);return false;">
				<table cellpadding="1" cellspacing="3">
					<tr class="hover tab1">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="lid">Login:</label></td>
						<td width="200px;" valign="top">
							<input type="text" name="lid" id="lid" />
						</td>
						<td valign="top"><small>Der wievielte Login soll dir angezeigt werden?</small></td>
					</tr>
				</table>
				<input type="submit" id="submit" name="ok" value="Los!" />
			</form>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<div id="loginid">Bitte gib eine Zahl ein!</div>
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php
if ($_GET['num']){
	echo "<script language='JavaScript' type='text/javascript'>refresh_login(".json_encode((string)$_GET['num'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP).");</script>";
}
?>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
