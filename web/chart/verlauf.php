<?php

require_once("../includes/functions.inc.php");

$id = (string) ($_GET['u'] ?? ''); // NICK%SERVER%USER
$result = dbquery("SELECT `u_id` FROM `users` WHERE MD5(CONCAT_WS('%', u_nick, u_server, u_chat)) = ?", [$id]);
$err = dbrows($result) != 1;

if (!$err) {
    $data = dbarray($result);
    $U_ID = $data['u_id'];

    require_once(__DIR__ . "/../../lib/pChart/pData.class");
    require_once(__DIR__ . "/../../lib/pChart/pChart.class");
    require_once(__DIR__ . "/../../lib/pChart/pCache.class");

    $month = date("n");
    $month2 = ($month == 1) ? 12 : $month - 1;
    $jahreswechsel = ($month == 1) ? 1 : 0;
    $year = date("Y");
    $year2 = date("Y") - $jahreswechsel;
    $sekunden_pro_tag = 60 * 60 * 24;
    $monate = [
        1 => 31,
        2 => 28 + intval(date("L")),
        3 => 31,
        4 => 30,
        5 => 31,
        6 => 30,
        7 => 31,
        8 => 31,
        9 => 30,
        10 => 31,
        11 => 30,
        12 => 31,
    ];
    $tage_diesen_monat = $monate[$month];
    $tage_letzten_monat = $monate[$month2];
    $erster_des_monats = mktime(0, 0, 0, $month, 1, $year);
    $erster_des_letzten_monats = mktime(0, 0, 0, $month2, 1, $year2);

    $a = [];
    $b = [];
    for ($j = 1; $j <= $tage_diesen_monat; $j++) {
        $r = dbquery(
            "SELECT count(`l_id`) AS `anzahl` FROM `logins` WHERE `l_u_id` = ? AND `l_time` >= ? AND `l_time` <= ?",
            [$U_ID, mktime(0, 0, 0, $month, $j, $year), mktime(0, 0, 0, $month, $j + 1, $year)]
        );
        $d = dbarray($r);
        $b[$j] = $d['anzahl'];
    }
    for ($k = 1; $k <= $tage_letzten_monat; $k++) {
        $r = dbquery(
            "SELECT count(`l_id`) AS `anzahl` FROM `logins` WHERE `l_u_id` = ? AND `l_time` >= ? AND `l_time` <= ?",
            [$U_ID, mktime(0, 0, 0, $month2, $k, $year2), mktime(0, 0, 0, $month2, $k + 1, $year2)]
        );
        $d = dbarray($r);
        $a[$k] = $d['anzahl'];
    }

    // Dataset definition
    $DataSet = new pData();
    $DataSet->AddPoint($a, "Serie1");
    $DataSet->AddPoint($b, "Serie2");
    for ($l = 1; $l <= 31; $l++) {
        $val = ($l < 10) ? "0" . $l : $l;
        $DataSet->AddPoint($val, "Serie3");
    }
    $DataSet->AddSerie("Serie1");
    $DataSet->AddSerie("Serie2");
    $DataSet->SetSerieName(date("F", $erster_des_letzten_monats), "Serie1");
    $DataSet->SetSerieName(date("F", $erster_des_monats), "Serie2");
    $DataSet->SetAbsciseLabelSerie("Serie3");
    $DataSet->SetYAxisName("Logins");
    $DataSet->SetXAxisName("Tag");
    $DataSet->SetYAxisUnit("");
    $DataSet->SetXAxisUnit("");

    // Initialise the graph
    $Test = new pChart(700, 240);
    $Test->drawGraphAreaGradient(132, 153, 172, 50, TARGET_BACKGROUND);

    // Graph area setup
    $Test->setFontProperties("Fonts/tahoma.ttf", 8);
    $Test->setGraphArea(60, 20, 585, 180);
    $Test->drawGraphArea(213, 217, 221, false);
    $Test->drawScale($DataSet->GetData(), $DataSet->GetDataDescription(), SCALE_NORMAL, 213, 217, 221, true, 0, 0);
    $Test->drawGraphAreaGradient(162, 183, 202, 50);
    $Test->drawGrid(4, true, 230, 230, 230, 20);

    // Draw the legend
    $Test->drawLegend(605, 20, $DataSet->GetDataDescription(), 236, 238, 240, 52, 58, 82);

    // Draw the title
    $Title = "Loginverlauf " . date("F", $erster_des_letzten_monats) . "/" . date("F", $erster_des_monats) . "  ";
    $Test->drawTextBox(0, 215, 700, 240, $Title, 0, 255, 255, 255, ALIGN_RIGHT, true, 0, 0, 0, 30);
    $Test->setShadowProperties();
    $Test->drawCubiccurve($DataSet->GetData(), $DataSet->GetDataDescription());
    $Test->clearShadow();
    # $Test->drawPlotGraph($DataSet->GetData(), $DataSet->GetDataDescription(), 2, 1, -1, -1, -1, true);

    // Render the picture
    $Test->addBorder(2);
    $Test->Render($_GET['u'] . ".png");
}
