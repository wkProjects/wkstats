<?php
use WkStats\Cron;
use WkStats\Database;

ignore_user_abort(true);
require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();
Database::query("ALTER TABLE `logins` ORDER BY `l_id`");
Database::query("ALTER TABLE `userData` ORDER BY `u_id`");
Database::query("ALTER TABLE `cotd` ORDER BY `c_id`");
Database::query("OPTIMIZE TABLE `logins`");
Database::query("OPTIMIZE TABLE `userData`");
Database::query("OPTIMIZE TABLE `cotd`");
?>
