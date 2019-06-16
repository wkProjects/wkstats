<?php
ignore_user_abort(true);
require("../includes/functions.inc.php");
dbquery("ALTER TABLE `logins` ORDER BY `l_id`");
dbquery("ALTER TABLE `userData` ORDER BY `u_id`");
dbquery("ALTER TABLE `userLogins` ORDER BY `u_id`");
dbquery("ALTER TABLE `userProfiles` ORDER BY `u_id`");
dbquery("ALTER TABLE `cotd` ORDER BY `c_id`");
dbquery("OPTIMIZE TABLE `logins`");
dbquery("OPTIMIZE TABLE `userData`");
dbquery("OPTIMIZE TABLE `userLogins`");
dbquery("OPTIMIZE TABLE `userProfiles`");
dbquery("OPTIMIZE TABLE `cotd`");
?>
