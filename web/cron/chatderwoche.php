<?php
require(__DIR__ . "/../includes/functions.inc.php");
requireCronAccess();
$result=dbquery("SELECT l_u_id FROM logins INNER JOIN userData on logins.l_u_id = userData.u_id WHERE logins.l_u_id != 0 AND userData.u_invisible != 1 AND l_timestamp > NOW() - INTERVAL 30 DAY GROUP BY l_u_id ORDER BY rand() LIMIT 1");
$data=dbarray($result);
$insert=dbquery("INSERT INTO `cotd` (`c_u_id`,`c_time`) VALUES (?, ?)", [$data['l_u_id'], time()]);
?>
