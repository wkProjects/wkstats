<?php
use WkStats\Cron;
use WkStats\Database;

// Picks a random visible chat with logins in the last 30 days as chat of the week (FeaturedChat).
// Inserts nothing if there is none.
require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();
Database::query("INSERT INTO `cotd` (`c_u_id`, `c_time`)
	SELECT l_u_id, UNIX_TIMESTAMP() FROM logins INNER JOIN userData ON logins.l_u_id = userData.u_id
	WHERE logins.l_u_id != 0 AND userData.u_invisible != 1 AND l_timestamp > NOW() - INTERVAL 30 DAY
	GROUP BY l_u_id ORDER BY RAND() LIMIT 1");
