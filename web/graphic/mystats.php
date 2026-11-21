<?php
use WkStats\Database;

require_once __DIR__ . '/../../bootstrap.php';
//USER BESTIMMEN
$id = (string)($_GET['u'] ?? ''); #NICK%SERVER%USER
$result = Database::query("SELECT `u_id` FROM `userData` WHERE MD5(CONCAT_WS('%',u_nick,u_server,u_chat)) = ?", [$id]);
$err = (Database::rows($result) == 1) ? false : true;
if (!$err) {
    $data = Database::fetch($result);
    $U_ID = $data['u_id'];

    $result_reg = Database::query("SELECT `u_time`,`u_name` FROM `userData` WHERE `u_id` = ?", [$U_ID]);
    $data_reg = Database::fetch($result_reg);
    $reg = date("d.m.Y", $data_reg['u_time']);
    $name = $data_reg['u_name'];

    $result_total = Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ?", [$U_ID]);
    $data_total = Database::fetch($result_total);
    $logins[0][0] = $data_total['anzahl'];

    $result_total_reg = Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0", [$U_ID]);
    $data_total_reg = Database::fetch($result_total_reg);
    $logins[0][1] = $data_total_reg['anzahl'];

//$result_total_guest=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = $U_ID AND l_gast = 1");
//$data_total_guest=Database::fetch($result_total_guest);
//$logins[0][2]=$data_total_guest['anzahl'];

    $result_heute = Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$U_ID]);
    $data_heute = Database::fetch($result_heute);
    $logins[1][0] = $data_heute['anzahl'];

    $result_heute_reg = Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY", [$U_ID]);
    $data_heute_reg = Database::fetch($result_heute_reg);
    $logins[1][1] = $data_heute_reg['anzahl'];

//$result_heute_guest=Database::query("SELECT count(1) as anzahl FROM `logins` WHERE l_valid = 1 AND l_u_id = $U_ID AND l_gast = 1 AND l_timestamp >= CURRENT_DATE() AND l_timestamp < CURRENT_DATE() + INTERVAL 1 DAY");
//$data_heute_guest=Database::fetch($result_heute_guest);
//$logins[1][2]=$data_heute_guest['anzahl'];
}

//BILDERZEUGUNG
switch ($_GET['s']) {
    default:
    case "aqua":
        $im = imagecreatefromgif("aqua.gif");
        $fcolor = imagecolorallocate($im, 255, 255, 255);
        break;
    case "braun":
        $im = imagecreatefromgif("braun.gif");
        $fcolor = imagecolorallocate($im, 255, 255, 255);
        break;
    case "hellblau":
        $im = imagecreatefromgif("blau-hell.gif");
        $fcolor = imagecolorallocate($im, 255, 51, 0);
        break;
    case "blau":
        $im = imagecreatefromgif("blau.gif");
        $fcolor = imagecolorallocate($im, 255, 153, 0);
        break;
    case "gelb":
        $im = imagecreatefromgif("gelb.gif");
        $fcolor = imagecolorallocate($im, 0, 0, 0);
        break;
    case "dunkelgrau":
        $im = imagecreatefromgif("grau-dunkel.gif");
        $fcolor = imagecolorallocate($im, 255, 100, 0);
        break;
    case "hellgrau":
        $im = imagecreatefromgif("grau-hell.gif");
        $fcolor = imagecolorallocate($im, 136, 0, 0);
        break;
    case "gruen":
        $im = imagecreatefromgif("gruen.gif");
        $fcolor = imagecolorallocate($im, 20, 20, 20);
        break;
    case "dunkelgruen":
        $im = imagecreatefromgif("gruen-dunkel.gif");
        $fcolor = imagecolorallocate($im, 170, 170, 170);
        break;
    case "lila":
        $im = imagecreatefromgif("lila.gif");
        $fcolor = imagecolorallocate($im, 210, 210, 210);
        break;
    case "oliv":
        $im = imagecreatefromgif("oliv.gif");
        $fcolor = imagecolorallocate($im, 210, 210, 210);
        break;
    case "orange":
        $im = imagecreatefromgif("orange.gif");
        $fcolor = imagecolorallocate($im, 44, 44, 44);
        break;
    case "pink":
        $im = imagecreatefromgif("pink.gif");
        $fcolor = imagecolorallocate($im, 22, 22, 22);
        break;
    case "rose":
        $im = imagecreatefromgif("rose.gif");
        $fcolor = imagecolorallocate($im, 0, 0, 0);
        break;
    case "rot":
        $im = imagecreatefromgif("rot.gif");
        $fcolor = imagecolorallocate($im, 180, 180, 180);
        break;
    case "weiss":
        $im = imagecreatefromgif("weiss.gif");
        $fcolor = imagecolorallocate($im, 0, 0, 0);
        break;
    case "schwarz":
        $im = imagecreatefromgif("schwarz.gif");
        $fcolor = imagecolorallocate($im, 240, 0, 0);
        break;
}

// GD resolves font paths itself, not via PHP's working directory, so this must be absolute.
const FONT = __DIR__ . "/DejaVuSansCondensed.ttf";
const FONTSIZE=9;
if (!$err) {
    imagettftext($im, FONTSIZE, 0, 8, 15, $fcolor, FONT, "Statistik für:");
    imagettftext($im, FONTSIZE, 0, 8, 27, $fcolor, FONT, $name);
    imagettftext($im, FONTSIZE, 0, 8, 39, $fcolor, FONT, $reg);

    imagettftext($im, FONTSIZE, 0, 94, 15, $fcolor, FONT, "Insgesamt");
    imagettftext($im, FONTSIZE, 0, 94, 37, $fcolor, FONT, $logins[0][0]);

    imagettftext($im, FONTSIZE, 0, 186, 15, $fcolor, FONT, "Heute");
    imagettftext($im, FONTSIZE, 0, 175, 37, $fcolor, FONT, $logins[1][0]);

    imagettftext($im, FONTSIZE, 0, 118, 55, $fcolor, FONT, "Davon registriert");
    imagettftext($im, FONTSIZE, 0, 94, 74, $fcolor, FONT, $logins[0][1]);
    imagettftext($im, FONTSIZE, 0, 175, 74, $fcolor, FONT, $logins[1][1]);

} else {
    imagettftext($im, FONTSIZE, 0, 8, 15, $fcolor, FONT, "Ungültiger Benutzer!");
}
imagettftext($im, FONTSIZE, 0, 164, 92, $fcolor, FONT, "© wkstats.de");

header("Content-Type: image/png");
imagepng($im);
?>
