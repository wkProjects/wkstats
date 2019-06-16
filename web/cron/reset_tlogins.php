<?php
ignore_user_abort(true);

require("../includes/functions.inc.php");
$del1=dbquery("UPDATE `userLogins` SET `u_tlogins`=0,`u_trlogins`=0,`u_tglogins`=0");
$del2=dbquery("UPDATE `stats` SET `s_tlogins`=0,`s_trlogins`=0,`s_tglogins`=0");
if (!$del1 || !$del2){
	die("Löschfehler");
}
?>
