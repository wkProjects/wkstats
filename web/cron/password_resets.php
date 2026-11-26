<?php
// For schedulers that call URLs (header X-Cron-Token, see WkStats\Cron). The job itself: bin/console cron:password-resets
/** @var WkStats\App $app */
$app = require __DIR__ . '/../../bootstrap.php';
WkStats\Cron::run($app, 'cron:password-resets');
