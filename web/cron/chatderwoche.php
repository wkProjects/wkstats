<?php
require("../includes/functions.inc.php");
$result=dbquery("SELECT count(1) AS total_logins,l_u_id FROM logins WHERE l_u_id != 0 AND l_timestamp > NOW() - INTERVAL 30 DAY GROUP BY l_u_id ORDER BY rand() LIMIT 1");
$data=dbarray($result);
$insert=dbquery("INSERT INTO `cotd` (`c_u_id`,`c_time`) VALUES ('".$data['l_u_id']."','".time()."')");
?>
