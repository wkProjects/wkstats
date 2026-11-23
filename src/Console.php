<?php

namespace WkStats;

use Symfony\Component\Console\Application;
use WkStats\Command\ChatOfTheWeekCommand;
use WkStats\Command\CleanupChatsCommand;
use WkStats\Command\PasswordResetsCommand;

/** The commands of bin/console: the cron jobs. web/cron/*.php runs the same commands over HTTP (Cron::run()). */
final class Console
{
    public static function application(): Application
    {
        $application = new Application('wkstats');
        $application->addCommands([new ChatOfTheWeekCommand(), new CleanupChatsCommand(), new PasswordResetsCommand()]);
        return $application;
    }
}
