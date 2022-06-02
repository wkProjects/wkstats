<?php require("_header.inc.php"); 
if (!$_SESSION['angemeldet']){
	require("_notloggedin.inc.php");
	require("_sidebar.inc.php"); 
	require("_footer.inc.php");
	die();
}
?>
<script language="JavaScript" type="text/javascript" src="scripts/stats/gesamt/stats.js"></script>
<div id="content">
	<div class="post">
		<div class="post_head"></div>

			<div class="post_content sites" style="padding-top: 10px;">
                Gesamtstatistik - <a href="/statistik/detail/">Detailstatistik</a>
			</div>

		<div class="post_foot"></div>
	</div>
	
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Einstellungen</h3>
			<form id="tlform" name="form" method="post" action="#" onsubmit="$('submit').disable();refresh_toplist();return false;">
				<table cellpadding="1" cellspacing="3">
					<tr class="hover tab1">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="start">Topliste:</label></td>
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
				<input type="hidden" id="u_id" name="u_id" value="<?=$_SESSION['u_id'];?>" />
				<input type="submit" id="submit" name="ok" value="Zeig mir die Topliste!" />
			</form>&nbsp;
		</div>
		<div class="post_foot"></div>
	</div>

	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Statistiken</h3>
						<div id="stats">
				<table cellpadding="3" cellspacing="1">
					<tr>
						<td class="most_logins_top">Insgesamt:</td>
						<td class="most_logins_top2">Heute:</td>
					</tr>
					<tr>
						<td>
							<table style="border: 0px; width: 325px;" cellpadding="1" cellspacing="1">
								<tr class="hover_blue">
									<td><b>Logins:</b></td>
									<td id="gesamt_total"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
								<tr class="hover_blue">
									<td><img src="style/images/rot2.png" alt="" /> Davon registriert:</td>
									<td id="reglogins_total"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
								<tr class="hover_blue">
									<td><img src="style/images/gruen2.png" alt="" /> Davon G&auml;ste:</td>
									<td id="guestlogins_total"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
							</table>
							<br />
							<table style="border: 0px; width: 320px;" cellpadding="0" cellspacing="0">
								<tr>
									<td id="graph_total" style="text-align:center;"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
							</table>
						</td>
						<td>
							<table style="border: 0px; width: 325px;" cellpadding="1" cellspacing="1">
								<tr class="hover_blue">
									<td><b>Logins:</b></td>
									<td id="gesamt_today"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
								<tr class="hover_blue">
									<td><img src="style/images/rot2.png" alt="" /> Davon registriert:</td>
									<td id="reglogins_today"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
								<tr class="hover_blue">
									<td><img src="style/images/gruen2.png" alt="" /> Davon G&auml;ste:</td>
									<td id="guestlogins_today"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
							</table>
							<br />
							<table style="border: 0px; width: 320px;" cellpadding="0" cellspacing="0">
								<tr>
									<td id="graph_today" style="text-align:center;"><img src='style/images/ajax-loader_stats.gif' alt='L&auml;dt...' /></td>
								</tr>
							</table>
						</td>
					</tr>
				</table>
			</div>
		</div>
		<div class="post_foot"></div>
	</div>
	
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Topliste</h3>
			<div id="toplist">Bitte warten, Daten werden geladen...</div>
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<script language="JavaScript" type="text/javascript">document.observe('dom:loaded', function(){refresh_stats();setTimeout("refresh_toplist()", 100);});</script>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
