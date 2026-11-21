<?php
error_reporting(0);
require("_header.inc.php");
$logins=$rlogins=$glogins=$tlogins=$trlogins=$tglogins=$chats=$quota=$rquota=$gquota=$day=$rday=$gday=array(0,0,0,0,0);
$result=dbquery("SELECT * FROM `stats`");

while ($data=dbarray($result)){
	$logins[0]=$logins[0]+$data['s_logins'];
	$rlogins[0]=$rlogins[0]+$data['s_rlogins'];
	$glogins[0]=$glogins[0]+$data['s_glogins'];
	$logins[$data['s_server']]=$logins[$data['s_server']]+$data['s_logins'];
	$rlogins[$data['s_server']]=$rlogins[$data['s_server']]+$data['s_rlogins'];
	$glogins[$data['s_server']]=$glogins[$data['s_server']]+$data['s_glogins'];

	$tlogins[0]=$tlogins[0]+$data['s_tlogins'];
	$trlogins[0]=$trlogins[0]+$data['s_trlogins'];
	$tglogins[0]=$tglogins[0]+$data['s_tglogins'];
	$tlogins[$data['s_server']]=$tlogins[$data['s_server']]+$data['s_tlogins'];
	$trlogins[$data['s_server']]=$trlogins[$data['s_server']]+$data['s_trlogins'];
	$tglogins[$data['s_server']]=$tglogins[$data['s_server']]+$data['s_tglogins'];
	$chats[0]=$chats[0]+$data['s_chats'];
	$chats[$data['s_server']]=$chats[$data['s_server']]+$data['s_chats'];
}

$now = new DateTime("now");
$firstLogin = new DateTime("2009-06-22T14:00:00+0200");
$diff = $firstLogin->diff($now);

$last=time();
$first=mktime(14,0,0,6,22,2009);
$exist=floor(($last-$first)/ (60*60*24));
for ($i=0;$i<=4;$i++){
	$rday[$i]=round($rlogins[$i]/$exist);
	$gday[$i]=round($glogins[$i]/$exist);
	$day[$i]=round($logins[$i]/$exist);
	$rquota[$i]=round($rlogins[$i]/$chats[$i]);
	$gquota[$i]=round($glogins[$i]/$chats[$i]);
	$quota[$i]=round($logins[$i]/$chats[$i]);
}

$monate=["","Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
$curMonth=new DateTimeImmutable("first day of this month");
$prevMonth=$curMonth->modify("-1 month");
$today=(int)date("j");
$loginsByMonth=function (DateTimeImmutable $m, int $lastDay) {
	$values=array_fill(1, 31, null);
	for ($d=1;$d<=$lastDay;$d++) $values[$d]=0;
	$result=dbquery("SELECT `day`,`logins` FROM `statsMonth` WHERE `day` LIKE ?", [$m->format("Y_m")."_%"]);
	while ($data=dbarray($result)){
		$d=(int)explode("_",$data['day'])[2];
		if ($d>=1 && $d<=$lastDay) $values[$d]=(int)$data['logins'];
	}
	return array_values($values);
};
$chartData=[
	"labels"=>range(1,31),
	"prev"=>["label"=>$monate[(int)$prevMonth->format("n")], "data"=>$loginsByMonth($prevMonth,(int)$prevMonth->format("t"))],
	"cur"=>["label"=>$monate[(int)$curMonth->format("n")], "data"=>$loginsByMonth($curMonth,$today)],
];
?>
<div id="content">
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
	       <h3>Nutzungsstatistiken</h3>
	       <p>Wir existieren nun schon seit <?=formatExistTime($diff);?> und möchten euch hier nun mal zeigen, was wir seitdem schon alles gezählt haben.</p>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
			<h3>Tägliche Logins in allen Chats</h3>
			<br />
			<div style="position: relative; width: 100%; height: 260px;">
				<canvas id="loginChart" role="img" aria-label="Tägliche Logins <?=$chartData['prev']['label']?> und <?=$chartData['cur']['label']?>"></canvas>
			</div>
			<script src="/scripts/chart.umd.min.js"></script>
			<script type="text/javascript">
			(function () {
				var d = <?=json_encode($chartData, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE);?>;
				var fmt = new Intl.NumberFormat("de-DE");
				new Chart(document.getElementById("loginChart"), {
					type: "line",
					data: {
						labels: d.labels,
						datasets: [
							{ label: d.prev.label, data: d.prev.data, borderColor: "#eb6834", backgroundColor: "#eb6834" },
							{ label: d.cur.label, data: d.cur.data, borderColor: "#2a78d6", backgroundColor: "#2a78d6" }
						]
					},
					options: {
						maintainAspectRatio: false,
						interaction: { mode: "index", intersect: false },
						elements: {
							line: { borderWidth: 2, tension: 0.25 },
							point: { radius: 0, hoverRadius: 5, hitRadius: 8 }
						},
						scales: {
							x: { title: { display: true, text: "Tag" }, grid: { display: false } },
							y: { beginAtZero: true, title: { display: true, text: "Logins" },
								ticks: { callback: function (v) { return fmt.format(v); } },
								grid: { color: "rgba(0,0,0,0.08)" } }
						},
						plugins: {
							legend: { position: "top", align: "end", labels: { boxWidth: 12, boxHeight: 2 } },
							tooltip: {
								callbacks: {
									title: function (items) { return "Tag " + items[0].label; },
									label: function (c) { return " " + c.dataset.label + ": " + fmt.format(c.parsed.y); }
								}
							}
						}
					}
				});
			})();
			</script>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
	       <h3>Chats registriert:</h3>
	       <p>Insgesamt haben wir Logins in <strong><?=$chats[0]?></strong> Chats gezählt. Auf welchen Servern diese Chats sind seht ihr in der Tabelle unten.</p>
	       <br />
	       <table style="border: 0px; width: 100%" class="facts_table" cellpadding="3" cellspacing="0">
                <tr class="tab1">
                    <td class="facts right"><strong>Insgesamt:</strong></td>
                    <td class="facts right"><strong>Server 1</strong></td>
                    <td class="facts right"><strong>Server 2</strong></td>
                    <td class="facts right"><strong>Server 3</strong></td>
                    <td class="facts right"><strong>Server 4</strong></td>
                </tr>
                <tr class="tab2">
                    <td><?=$chats[0]?></td>
                    <td><?=$chats[1]?></td>
                    <td><?=$chats[2]?></td>
                    <td><?=$chats[3]?></td>
                    <td><?=$chats[4]?></td>
                </tr>
            </table>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
	       <h3>Logins insgesamt:</h3>
	       <table style="border: 0px; width: 100%" class="facts_table" cellpadding="3" cellspacing="0">
                <tr class="tab1">
                    <td></td>
                    <td class="facts right"><strong>Total</strong></td>
                    <td class="facts right"><strong>Server 1</strong></td>
                    <td class="facts right"><strong>Server 2</strong></td>
                    <td class="facts right"><strong>Server 3</strong></td>
                    <td class="facts right"><strong>Server 4</strong></td>
                </tr>
                <tr class="tab2">
                    <td class="facts left"><strong>Insgesamt:</strong></td>
                    <td><?=$logins[0];?></td>
                    <td><?=$logins[1];?></td>
                    <td><?=$logins[2];?></td>
                    <td><?=$logins[3];?></td>
                    <td><?=$logins[4];?></td>
                </tr>
                <tr class="tab1">
                    <td class="facts left" style="padding-left: 10px;">Registrierte:</td>
                    <td><?=$rlogins[0]?><br /><?=round(($rlogins[0]/$logins[0])*100,1);?>%</td>
                    <td><?=$rlogins[1]?><br /><?=round(($rlogins[1]/$logins[1])*100,1);?>%</td>
                    <td><?=$rlogins[2]?><br /><?=round(($rlogins[2]/$logins[2])*100,1);?>%</td>
                    <td><?=$rlogins[3]?><br /><?=round(($rlogins[3]/$logins[3])*100,1);?>%</td>
                    <td><?=$rlogins[4]?><br /><?=round(($rlogins[4]/$logins[4])*100,1);?>%</td>
                </tr>
                <tr class="tab2">
                    <td class="facts left" style="padding-left: 5px;">Gäste:</td>
                    <td><?=$glogins[0]?><br /><?=round(($glogins[0]/$logins[0])*100,1);?>%</td>
                    <td><?=$glogins[1]?><br /><?=round(($glogins[1]/$logins[1])*100,1);?>%</td>
                    <td><?=$glogins[2]?><br /><?=round(($glogins[2]/$logins[2])*100,1);?>%</td>
                    <td><?=$glogins[3]?><br /><?=round(($glogins[3]/$logins[3])*100,1);?>%</td>
                    <td><?=$glogins[4]?><br /><?=round(($glogins[4]/$logins[4])*100,1);?>%</td>
                </tr>
			</table>
		</div>
		<div class="post_foot"></div>
	</div>
<?php /*
	<div class="post">
		<div class="post_head"></div>
		<div class="post_content">
	       <h3>Logins heute:</h3>
	       <table style="border: 0px; width: 100%" class="facts_table" cellpadding="3" cellspacing="0">
               <tr class="tab1">
                    <td></td>
                    <td class="facts right"><strong>Total</strong></td>
                    <td class="facts right"><strong>Server 1</strong></td>
                    <td class="facts right"><strong>Server 2</strong></td>
                    <td class="facts right"><strong>Server 3</strong></td>
                    <td class="facts right"><strong>Server 4</strong></td>
                </tr>
                <tr class="tab2">
                    <td class="facts left"><strong>Insgesamt:</strong></td>
                    <td><?=$tlogins[0];?></td>
                    <td><?=$tlogins[1];?></td>
                    <td><?=$tlogins[2];?></td>
                    <td><?=$tlogins[3];?></td>
                    <td><?=$tlogins[4];?></td>
                </tr>
                <tr class="tab1">
                    <td class="facts left" style="padding-left: 10px;">Registrierte:</td>
                    <td><?=$trlogins[0]?><br /><?=round(($trlogins[0]/$tlogins[0])*100,1);?>%</td>
                    <td><?=$trlogins[1]?><br /><?=round(($trlogins[1]/$tlogins[1])*100,1);?>%</td>
                    <td><?=$trlogins[2]?><br /><?=round(($trlogins[2]/$tlogins[2])*100,1);?>%</td>
                    <td><?=$trlogins[3]?><br /><?=round(($trlogins[3]/$tlogins[3])*100,1);?>%</td>
                    <td><?=$trlogins[4]?><br /><?=round(($trlogins[4]/$tlogins[4])*100,1);?>%</td>
                </tr>
                <tr class="tab2">
                    <td class="facts left" style="padding-left: 5px;">Gäste:</td>
                    <td><?=$tglogins[0]?><br /><?=round(($tglogins[0]/$tlogins[0])*100,1);?>%</td>
                    <td><?=$tglogins[1]?><br /><?=round(($tglogins[1]/$tlogins[1])*100,1);?>%</td>
                    <td><?=$tglogins[2]?><br /><?=round(($tglogins[2]/$tlogins[2])*100,1);?>%</td>
                    <td><?=$tglogins[3]?><br /><?=round(($tglogins[3]/$tlogins[3])*100,1);?>%</td>
                    <td><?=$tglogins[4]?><br /><?=round(($tglogins[4]/$tlogins[4])*100,1);?>%</td>
                </tr>
			</table>
		</div>
		<div class="post_foot"></div>
	</div>
     */ ?>
	<div class="post">
    	<div class="post_head"></div>
		<div class="post_content">
	       <h3>Logins pro Chat (Durchschnittlich):</h3>
	       <table style="border: 0px; width: 100%" class="facts_table" cellpadding="3" cellspacing="0">
                <tr class="tab1">
                    <td></td>
                    <td class="facts right"><strong>Total</strong></td>
                    <td class="facts right"><strong>Server 1</strong></td>
                    <td class="facts right"><strong>Server 2</strong></td>
                    <td class="facts right"><strong>Server 3</strong></td>
                    <td class="facts right"><strong>Server 4</strong></td>
                </tr>
                <tr class="tab2">
                    <td class="facts left"><strong>Insgesamt:</strong></td>
                    <td><?=$quota[0];?></td>
                    <td><?=$quota[1];?></td>
                    <td><?=$quota[2];?></td>
                    <td><?=$quota[3];?></td>
                    <td><?=$quota[4];?></td>
                </tr>
                <tr class="tab1">
                    <td class="facts left" style="padding-left: 10px;">Registrierte:</td>
                    <td><?=$rquota[0]?></td>
                    <td><?=$rquota[1]?></td>
                    <td><?=$rquota[2]?></td>
                    <td><?=$rquota[3]?></td>
                    <td><?=$rquota[4]?></td>
                </tr>
                <tr class="tab2">
                    <td class="facts left" style="padding-left: 10px;">Gäste:</td>
                    <td><?=$gquota[0]?></td>
                    <td><?=$gquota[1]?></td>
                    <td><?=$gquota[2]?></td>
                    <td><?=$gquota[3]?></td>
                    <td><?=$gquota[4]?></td>
                </tr>
            </table>
		</div>
		<div class="post_foot"></div>
	</div>
	<div class="post">
    	<div class="post_head"></div>
		<div class="post_content">
	       <h3>Logins pro Tag (Durchschnittlich):</h3>
	       <table style="border: 0px; width: 100%" class="facts_table" cellpadding="3" cellspacing="0">
                <tr class="tab1">
                    <td></td>
                    <td class="facts right"><strong>Total</strong></td>
                    <td class="facts right"><strong>Server 1</strong></td>
                    <td class="facts right"><strong>Server 2</strong></td>
                    <td class="facts right"><strong>Server 3</strong></td>
                    <td class="facts right"><strong>Server 4</strong></td>
                </tr>
                <tr class="tab2">
                    <td class="facts left"><strong>Insgesamt:</strong></td>
                    <td><?=$day[0];?></td>
                    <td><?=$day[1];?></td>
                    <td><?=$day[2];?></td>
                    <td><?=$day[3];?></td>
                    <td><?=$day[4];?></td>
                </tr>
                <tr class="tab1">
                    <td style="padding-left: 10px;" class="facts left">Registrierte:</td>
                    <td><?=$rday[0]?></td>
                    <td><?=$rday[1]?></td>
                    <td><?=$rday[2]?></td>
                    <td><?=$rday[3]?></td>
                    <td><?=$rday[4]?></td>
                </tr>
                <tr class="tab2">
                    <td style="padding-left: 10px;" class="facts left">Gäste:</td>
                    <td><?=$gday[0]?></td>
                    <td><?=$gday[1]?></td>
                    <td><?=$gday[2]?></td>
                    <td><?=$gday[3]?></td>
                    <td><?=$gday[4]?></td>
                </tr>
            </table>
		</div>
		<div class="post_foot"></div>
	</div>
</div>
<?php require("_sidebar.inc.php"); require("_footer.inc.php"); ?>
