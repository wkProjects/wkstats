<?php
header('Content-type: text/xml');
require("../../../includes/functions.inc.php");
$U_ID=(empty($_POST['id']))?$_SESSION['u_id']:$_POST['id'];
$result_total_reg=dbquery("SELECT `u_rlogins` as anzahl FROM `userLogins` WHERE `u_id`=$U_ID");
$data_total_reg=dbarray($result_total_reg);
$logins[0][1]=$data_total_reg['anzahl'];

$result_total_guest=dbquery("SELECT `u_glogins` as anzahl FROM `userLogins` WHERE `u_id`=$U_ID");
$data_total_guest=dbarray($result_total_guest);
$logins[0][2]=$data_total_guest['anzahl'];

$logins[0][0]=$logins[0][1]+$logins[0][2];

$result_heute_reg=dbquery("SELECT `u_trlogins` as anzahl FROM `userLogins` WHERE `u_id`=$U_ID");
$data_heute_reg=dbarray($result_heute_reg);
$logins[1][1]=$data_heute_reg['anzahl'];

$result_heute_guest=dbquery("SELECT `u_tglogins` as anzahl FROM `userLogins` WHERE `u_id`=$U_ID");
$data_heute_guest=dbarray($result_heute_guest);
$logins[1][2]=$data_heute_guest['anzahl'];

$logins[1][0]=$logins[1][1]+$logins[1][2];
?>
<?xml version="1.0" encoding="UTF-8"?>
<stats>
<logins type="total">
<lg type="total"><?=$logins[0][0]?></lg>
<lg type="reg"><?=$logins[0][1]?></lg>
<lg type="guest"><?=$logins[0][2]?></lg>
</logins>
<logins type="today">
<lg type="total"><?=$logins[1][0]?></lg>
<lg type="reg"><?=$logins[1][1]?></lg>
<lg type="guest"><?=$logins[1][2]?></lg>
</logins>
</stats>
