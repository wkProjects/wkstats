<?php
use WkStats\Cron;

require_once __DIR__ . '/../../bootstrap.php';
Cron::requireAccess();
echo time();
