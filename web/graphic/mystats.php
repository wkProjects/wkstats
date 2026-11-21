<?php
use WkStats\Embed;

require_once __DIR__ . '/../../bootstrap.php';
// Graphic embed: chats include this as <img src=".../graphic/<key>_<colour>.png">
$account = Embed::account((string)($_GET['u'] ?? ''));
$err = $account === null;
if (!$err) {
    $counts = Embed::counts($account['u_id']);
    $reg = date("d.m.Y", $account['u_time']);
    $name = $account['u_name'];
    Embed::sendCacheHeaders();
}

//BILDERZEUGUNG
switch ((string)($_GET['s'] ?? '')) {
    default:
    case "aqua":
        $im = imagecreatefromgif(__DIR__ . "/aqua.gif");
        $fcolor = imagecolorallocate($im, 255, 255, 255);
        break;
    case "braun":
        $im = imagecreatefromgif(__DIR__ . "/braun.gif");
        $fcolor = imagecolorallocate($im, 255, 255, 255);
        break;
    case "hellblau":
        $im = imagecreatefromgif(__DIR__ . "/blau-hell.gif");
        $fcolor = imagecolorallocate($im, 255, 51, 0);
        break;
    case "blau":
        $im = imagecreatefromgif(__DIR__ . "/blau.gif");
        $fcolor = imagecolorallocate($im, 255, 153, 0);
        break;
    case "gelb":
        $im = imagecreatefromgif(__DIR__ . "/gelb.gif");
        $fcolor = imagecolorallocate($im, 0, 0, 0);
        break;
    case "dunkelgrau":
        $im = imagecreatefromgif(__DIR__ . "/grau-dunkel.gif");
        $fcolor = imagecolorallocate($im, 255, 100, 0);
        break;
    case "hellgrau":
        $im = imagecreatefromgif(__DIR__ . "/grau-hell.gif");
        $fcolor = imagecolorallocate($im, 136, 0, 0);
        break;
    case "gruen":
        $im = imagecreatefromgif(__DIR__ . "/gruen.gif");
        $fcolor = imagecolorallocate($im, 20, 20, 20);
        break;
    case "dunkelgruen":
        $im = imagecreatefromgif(__DIR__ . "/gruen-dunkel.gif");
        $fcolor = imagecolorallocate($im, 170, 170, 170);
        break;
    case "lila":
        $im = imagecreatefromgif(__DIR__ . "/lila.gif");
        $fcolor = imagecolorallocate($im, 210, 210, 210);
        break;
    case "oliv":
        $im = imagecreatefromgif(__DIR__ . "/oliv.gif");
        $fcolor = imagecolorallocate($im, 210, 210, 210);
        break;
    case "orange":
        $im = imagecreatefromgif(__DIR__ . "/orange.gif");
        $fcolor = imagecolorallocate($im, 44, 44, 44);
        break;
    case "pink":
        $im = imagecreatefromgif(__DIR__ . "/pink.gif");
        $fcolor = imagecolorallocate($im, 22, 22, 22);
        break;
    case "rose":
        $im = imagecreatefromgif(__DIR__ . "/rose.gif");
        $fcolor = imagecolorallocate($im, 0, 0, 0);
        break;
    case "rot":
        $im = imagecreatefromgif(__DIR__ . "/rot.gif");
        $fcolor = imagecolorallocate($im, 180, 180, 180);
        break;
    case "weiss":
        $im = imagecreatefromgif(__DIR__ . "/weiss.gif");
        $fcolor = imagecolorallocate($im, 0, 0, 0);
        break;
    case "schwarz":
        $im = imagecreatefromgif(__DIR__ . "/schwarz.gif");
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
    imagettftext($im, FONTSIZE, 0, 94, 37, $fcolor, FONT, (string)$counts['total']);

    imagettftext($im, FONTSIZE, 0, 186, 15, $fcolor, FONT, "Heute");
    imagettftext($im, FONTSIZE, 0, 175, 37, $fcolor, FONT, (string)$counts['today']);

    imagettftext($im, FONTSIZE, 0, 118, 55, $fcolor, FONT, "Davon registriert");
    imagettftext($im, FONTSIZE, 0, 94, 74, $fcolor, FONT, (string)$counts['total_reg']);
    imagettftext($im, FONTSIZE, 0, 175, 74, $fcolor, FONT, (string)$counts['today_reg']);

} else {
    imagettftext($im, FONTSIZE, 0, 8, 15, $fcolor, FONT, "Ungültiger Benutzer!");
}
imagettftext($im, FONTSIZE, 0, 164, 92, $fcolor, FONT, "© wkstats.de");

header("Content-Type: image/png");
imagepng($im);
?>
