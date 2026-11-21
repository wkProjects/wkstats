<?php require("_header.inc.php"); 
if (empty($_SESSION['angemeldet'])){
	require("_notloggedin.inc.php");
	require("_sidebar.inc.php"); 
	require("_footer.inc.php");
	die();
}
?>
<script language="JavaScript" type="text/javascript" src="scripts/stats/detail/stats_special.js"></script>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
			<div class="post_content sites" style="padding-top: 10px;">
                <a href="/statistik">Gesamtstatistik</a> - Detailstatistik
			</div>

		<div class="post_foot"></div>
	</div>
	
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Einstellungen</h3>
			<form id="specialform" name="form" method="post" action="#">
				<table cellpadding="1" cellspacing="3">
					<tr class="hover tab1">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="start">Startzeit:</label></td>
						<td width="200px;" valign="top">
							<select name="f_d" id="f_d">
							</select>
							<select name="f_m" id="f_m">
							</select>
							<select name="f_y" id="f_y" >
							</select>
							<br />
							<select name="f_h" id="f_h" >
							</select>
							<select name="f_mi" id="f_mi" >
							</select>
							<select name="f_s" id="f_s" >
							</select>
						</td>
						<td valign="top"><small>Gib hier den Startzeitpunkt an:<br />DD-MM-YYYY<br />HH-MM-SS</small></td>
					</tr>
					<tr class="hover tab2">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="end">Endzeit:</label></td>
						<td width="200px;" valign="top">
							<select name="t_d" id="t_d">
							</select>
							<select name="t_m" id="t_m">
							</select>
							<select name="t_y" id="t_y" >
							</select>
							<br />
							<select name="t_h" id="t_h">
							</select>
							<select name="t_mi" id="t_mi">
							</select>
							<select name="t_s" id="t_s">
							</select>
						</td>
						<td valign="top"><small>Gib hier den Endzeitpunkt an:<br />DD-MM-YYYY<br />HH-MM-SS</small></td>
					</tr>
					<tr class="hover tab1">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="tlnum">Topliste:</label></td>
						<td width="200px;" valign="top">
							<select name="toplist" id="tlnum">
								<?php
								for ($i=5;$i<=50;$i++){
									if ($i%5==0){
										$selected=($i==10)?"selected":"";
										echo "<option value='$i' $selected>$i</option>";
									}
								}
								?>
							</select>
						</td>
						<td valign="top"><small>Wieviele User sollen in der Topliste angezeigt werden?</small></td>
					</tr>
				</table>
				<p class="center_text"><input type="submit" id="submit" name="ok" value="Zeig mir meine Statistiken!" /></p>
			</form>
		</div>
		<div class="post_foot"></div>
	</div>
	<div id="specialstats">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<p class="center_text">Bitte warten, Daten werden geladen...</p>
		</div>
		<div class="post_foot"></div>
	</div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
