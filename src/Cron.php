<?php

namespace WkStats;

use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/** The cron jobs are console commands (bin/console, Console); web/cron/*.php runs them for schedulers that call URLs. */
final class Cron
{
    /**
     * Allow cron scripts only from the command line, or over HTTP with the secret from CRON_TOKEN
     * sent as "X-Cron-Token" header. IP-based rules alone don't work behind a reverse proxy.
     */
    public static function requireAccess(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $token = (string)($_ENV['CRON_TOKEN'] ?? '');
        $given = (string)($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
        if ($token === '' || !hash_equals($token, $given)) {
            http_response_code(403);
            exit("Forbidden\n");
        }
    }

    /**
     * Entry point of web/cron/*.php: run console command $command over HTTP (see requireAccess()), or from an
     * existing crontab line "php web/cron/<script>.php [options]" (options are passed on). Ends the script with
     * the command's exit code; over HTTP, a failed run answers 500, the body is the command's output.
     */
    public static function run(App $app, string $command): never
    {
        self::requireAccess();
        ignore_user_abort(true);   // a scheduler that hangs up must not stop a run halfway
        $application = Console::application($app);
        $application->setAutoExit(false);
        if (PHP_SAPI === 'cli') {
            $argv = $_SERVER['argv'] ?? [];
            exit($application->run(new ArgvInput([$argv[0] ?? $command, $command, ...array_slice($argv, 1)])));
        }
        // Errors reach the exception handler in bootstrap.php (logged, generic page) instead of the output
        $application->setCatchExceptions(false);
        $input = new ArrayInput(['command' => $command]);
        $input->setInteractive(false);
        $output = new BufferedOutput();
        $exitCode = $application->run($input, $output);
        http_response_code($exitCode === 0 ? 200 : 500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $output->fetch();
        exit($exitCode);
    }
}
