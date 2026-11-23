<?php
// For schedulers that call URLs (header X-Cron-Token, see WkStats\Cron). The job itself: bin/console cron:password-resets
require_once __DIR__ . '/../../bootstrap.php';
WkStats\Cron::run('cron:password-resets');
