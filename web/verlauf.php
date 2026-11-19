<?php
//setlocale(LC_ALL, 'de_DE@euro', 'de_DE', 'de', 'ge');

require_once(__DIR__ . "/includes/functions.inc.php");
require_once(__DIR__ . "/../lib/pChart/pData.class");
require_once(__DIR__ . "/../lib/pChart/pChart.class");
require_once(__DIR__ . "/../lib/pChart/pCache.class");
$start=microtime(true);
$month=date("m");
$year=date("Y");
$month2=($month==1)?12:$month-1;
$month2=($month2<10)?"0".$month2:$month2;
$year2=($month2==12)?$year-1:$year;

$monate=["","Januar","Februar","März","April","Mai","Juni","Juli","August","September","Oktober","November","Dezember"];
$a=[];
$b=[];
//$data = apcu_fetch('verlauf_img');
if (true || $data === false) {




$result=dbquery("SELECT `day`,`logins` FROM `statsMonth` WHERE `day` LIKE ?", [$year."_".$month."_%"]);
while($data=dbarray($result)){
	$day=$data['day'];
	$logins=$data['logins'];
	$splitdate=explode("_",$day);
	$b[+$splitdate[2]]=$logins;
}

$result=dbquery("SELECT `day`,`logins` FROM `statsMonth` WHERE `day` LIKE ?", [$year2."_".$month2."_%"]);
while($data=dbarray($result)){
	$day=$data['day'];
	$logins=$data['logins'];
	$splitdate=explode("_",$day);
	$a[+$splitdate[2]]=$logins;
}

// Dataset definition
$DataSet = new pData;
for ($l=1;$l<=31;$l++){
	$val=($l<10)?"0".$l:$l;
	$a[+$l] = array_key_exists($l, $a) ? $a[$l] : 0;
	$b[+$l] = array_key_exists($l, $b) ? $b[$l] : 0;
	$DataSet->AddPoint($val,"Serie3");
}

ksort($a);
ksort($b);
$DataSet->AddPoint($a,"Serie1");
$DataSet->AddPoint($b,"Serie2");
$DataSet->AddSerie("Serie1");
$DataSet->AddSerie("Serie2");
$DataSet->SetSerieName($monate[intval($month2)],"Serie1");
$DataSet->SetSerieName($monate[intval($month)],"Serie2");
$DataSet->SetAbsciseLabelSerie("Serie3");
$DataSet->SetYAxisName("Logins");
$DataSet->SetXAxisName("Tag");
$DataSet->SetYAxisUnit("");
$DataSet->SetXAxisUnit("");

// Initialise the graph
$Verlauf = new pChart(670,240);
$Verlauf->drawGraphAreaGradient(132,153,172,50,TARGET_BACKGROUND);
// Graph area setup
$Verlauf->setFontProperties(__DIR__ . "/../lib/pChart/tahoma.ttf",8);
$Verlauf->setGraphArea(51,21,565,180);
$Verlauf->drawGraphArea(213,217,221,FALSE);
//$Verlauf->setFixedScale(0,200,4,0,31,2);
$Verlauf->drawScale($DataSet->GetData(),$DataSet->GetDataDescription(),SCALE_NORMAL,240,240,240,TRUE,0,0,FALSE,2);
$Verlauf->drawGraphAreaGradient(162,183,202,50);
$Verlauf->drawGrid(4,TRUE,230,230,230,20);
// Draw the legend
$Verlauf->drawLegend(580,20,$DataSet->GetDataDescription(),236,238,240,52,58,82);
// Draw the title
$Title = "Loginverlauf {$monate[intval($month2)]}/{$monate[intval($month)]}  ";
$Verlauf->drawTextBox(0,215,670,240,$Title,0,240,240,240,ALIGN_RIGHT,TRUE,0,0,0,30);
$Verlauf->drawOverlayBarGraph($DataSet->GetData(),$DataSet->GetDataDescription());
// Render the picture
$stop=microtime(true);
$laden = round(($stop - $start),2);
//$Verlauf->drawTextBox(0,215,670,240,"  Stand: ".strftime("%d.%m.%Y %H:%M:%S"),0,240,240,240,ALIGN_LEFT,TRUE,0,0,0,0);
$Verlauf->addBorder(2);
//apcu_add("verlauf_img", $data = serialize($Verlauf), 5*60);

}
//$img = unserialize($data);
$Verlauf->Stroke();
//$Verlauf->Render(BASE."style/images/verlauf_all.png");
//echo $stop-$start;
?>
