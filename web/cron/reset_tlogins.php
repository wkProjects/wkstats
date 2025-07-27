<?php
ignore_user_abort(true);

require("../includes/functions.inc.php");
$del2=dbquery("UPDATE `stats` SET `s_tlogins`=0,`s_trlogins`=0,`s_tglogins`=0");
if (!$del2){
	die("Löschfehler");
}
?>
