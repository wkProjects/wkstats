<?php

declare(strict_types=1);

namespace WkStats;

use Symfony\Component\Console\Application;
use WkProjects\WebCore\Command\CleanupSessionsCommand;
use WkProjects\WebCore\Command\MigrateCommand;
use WkProjects\WebCore\Command\PasswordResetsCommand;
use WkProjects\WebCore\PasswordResetMailer;
use WkStats\Command\AuditNicknamesCommand;
use WkStats\Command\ChatOfTheWeekCommand;
use WkStats\Command\CleanupChatsCommand;

/**
 * The commands of bin/console: the cron jobs (scheduled tasks in Coolify, e.g. "php /var/www/bin/console cron:password-resets")
 * and db:migrate (post-deployment command in Coolify: "php /var/www/bin/console db:migrate").
 */
final class Console
{
    public static function application(App $app): Application
    {
        $application = new Application('wkstats');
        $passwordMailer = new PasswordResetMailer(
            $app->db,
            $app->mail,
            $app->siteUrl,
            'wkstats.de',
            $app->path(...),
        );
        $application->addCommands([
            new AuditNicknamesCommand($app->db),
            new ChatOfTheWeekCommand($app),
            new CleanupChatsCommand($app),
            new CleanupSessionsCommand($app->db),
            new PasswordResetsCommand($passwordMailer),
            new MigrateCommand($app->migrations()),
        ]);
        return $application;
    }
}
