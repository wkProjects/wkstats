<?php
use WkStats\Cron;
use WkStats\Database;

require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();
$result=Database::query("SELECT l_u_id FROM logins INNER JOIN userData on logins.l_u_id = userData.u_id WHERE logins.l_u_id != 0 AND userData.u_invisible != 1 AND l_timestamp > NOW() - INTERVAL 30 DAY GROUP BY l_u_id ORDER BY rand() LIMIT 1");
$data=Database::fetch($result);
$insert=Database::query("INSERT INTO `cotd` (`c_u_id`,`c_time`) VALUES (?, ?)", [$data['l_u_id'], time()]);
?>
