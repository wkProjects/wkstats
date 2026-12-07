<?php

declare(strict_types=1);

namespace WkStats;

use Symfony\Component\Console\Application;
use WkStats\Command\ChatOfTheWeekCommand;
use WkStats\Command\CleanupChatsCommand;
use WkStats\Command\CleanupSessionsCommand;
use WkStats\Command\MigrateCommand;
use WkStats\Command\PasswordResetsCommand;

/**
 * The commands of bin/console: the cron jobs (scheduled tasks in Coolify, e.g. "php /var/www/bin/console cron:password-resets")
 * and db:migrate (post-deployment command in Coolify: "php /var/www/bin/console db:migrate").
 */
final class Console
{
    public static function application(App $app): Application
    {
        $application = new Application('wkstats');
        $application->addCommands([new ChatOfTheWeekCommand($app), new CleanupChatsCommand($app), new CleanupSessionsCommand($app), new PasswordResetsCommand($app), new MigrateCommand($app)]);
        return $application;
    }
}
