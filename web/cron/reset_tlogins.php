<?php
use WkStats\Cron;
use WkStats\Database;

ignore_user_abort(true);

require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();
$del2=Database::query("UPDATE `stats` SET `s_tlogins`=0,`s_trlogins`=0,`s_tglogins`=0");
if (!$del2){
	die("Löschfehler");
}
?>
