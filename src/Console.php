<?php

declare(strict_types=1);

namespace WkStats;

use Symfony\Component\Console\Application;
use WkStats\Command\ChatOfTheWeekCommand;
use WkStats\Command\CleanupChatsCommand;
use WkStats\Command\PasswordResetsCommand;

/** The commands of bin/console: the cron jobs (scheduled tasks in Coolify, e.g. "php /var/www/bin/console cron:password-resets"). */
final class Console
{
    public static function application(App $app): Application
    {
        $application = new Application('wkstats');
        $application->addCommands([new ChatOfTheWeekCommand($app), new CleanupChatsCommand($app), new PasswordResetsCommand($app)]);
        return $application;
    }
}
