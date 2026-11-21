<?php
ignore_user_abort(true);
require(__DIR__ . "/../includes/functions.inc.php");
requireCronAccess();
dbquery("ALTER TABLE `logins` ORDER BY `l_id`");
dbquery("ALTER TABLE `userData` ORDER BY `u_id`");
dbquery("ALTER TABLE `cotd` ORDER BY `c_id`");
dbquery("OPTIMIZE TABLE `logins`");
dbquery("OPTIMIZE TABLE `userData`");
dbquery("OPTIMIZE TABLE `cotd`");
?>
