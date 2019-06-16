<?php require("../_header.inc.php"); 
if ($_SESSION['u_admin']!=1){
	require(BASE."_notadmin.inc.php");
	require(BASE."_sidebar.inc.php"); 
	require(BASE."_footer.inc.php");
	die();
}
?>
<script language="JavaScript" type="text/javascript" src="scripts/stats/detail/stats_special.php?u_id=<?=$_GET['u_id'];?>"></script>
<script language="JavaScript" type="text/javascript" src="scripts/createselect.js"></script>
<script type='text/javascript' language='JavaScript'>function init(){
	jetzt=new Date();
	datum=new Array();
	datum['monat']=jetzt.getMonth() + 1;
	datum['tag']=jetzt.getDate();
	datum['jahr']=jetzt.getFullYear();
	datum['stunde']=jetzt.getHours();
	datum['minute']=jetzt.getMinutes();
	datum['sekunde']=jetzt.getSeconds();
	return datum;
}
datum=init();
</script>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
			<div class="post_content sites" style="padding-top: 10px;">
                <a href="/statistik/admin/<?=$_GET['u_id'];?>/">Gesamtstatistik</a> - Detailstatistik
			</div>

		<div class="post_foot"></div>
	</div>
	
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Einstellungen</h3>
			<form name="form" method="post" action="#" onsubmit="refresh_special();return false;">
				<table cellpadding="1" cellspacing="3">
					<tr class="hover tab1">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="start">Startzeit:</label></td>
						<td width="200px;" valign="top">
							<select name="f_d" id="f_d">
								<script language="JavaScript" type="text/javascript">
									createselect(1,31,0,false);
								</script>
							</select>
							<select name="f_m" id="f_m">
								<script language="JavaScript" type="text/javascript">
									createselect(1,12,datum['monat'],true);
								</script>
							</select>
							<select name="f_y" id="f_y" >
								<script language="JavaScript" type="text/javascript">
									createselect(2009,datum["jahr"],datum["jahr"],false);
								</script>
							</select>
							<br />
							<select name="f_h" id="f_h" >
								<script language="JavaScript" type="text/javascript">
									createselect(0,23,0,false);
								</script>
							</select>
							<select name="f_mi" id="f_mi" >
								<script language="JavaScript" type="text/javascript">
									createselect(0,59,0,false);
								</script>
							</select>
							<select name="f_s" id="f_s" >
								<script language="JavaScript" type="text/javascript">
									createselect(0,59,0,false);
								</script>
							</select>
						</td>
						<td valign="top"><small>Gib hier den Startzeitpunkt an:<br />DD-MM-YYYY<br />HH-MM-SS</small></td>
					</tr>
					<tr class="hover tab2">
						<td width="170px;" valign="top"><label style="cursor: pointer; font-weight: bold;" for="end">Endzeit:</label></td>
						<td width="200px;" valign="top">
							<select name="t_d" id="t_d">
								<script language="JavaScript" type="text/javascript">
									createselect(1,31,datum["tag"],false);
								</script>
							</select>
							<select name="t_m" id="t_m">
								<script language="JavaScript" type="text/javascript">
									createselect(1,12,datum['monat'],true);
								</script>
							</select>
							<select name="t_y" id="t_y" >
								<script language="JavaScript" type="text/javascript">
									createselect(2009,datum['jahr'],datum['jahr'],false);
								</script>
							</select>
							<br />
							<select name="t_h" id="t_h">
								<script language="JavaScript" type="text/javascript">
									createselect(0,23,datum['stunde'],false);
								</script>
							</select>
							<select name="t_mi" id="t_mi">
								<script language="JavaScript" type="text/javascript">
									createselect(0,59,datum['minute'],false);
								</script>
							</select>
							<select name="t_s" id="t_s">
								<script language="JavaScript" type="text/javascript">
									createselect(0,59,datum['sekunde'],false);
								</script>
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
	<script language="JavaScript" type="text/javascript">refresh_special();</script>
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
<?php require(BASE."_sidebar.inc.php"); require(BASE."_footer.inc.php"); ?>
