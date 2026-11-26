<?php

declare(strict_types=1);

namespace WkStats\Tests\Support;

/**
 * PHP's built-in web server on web/, with the test environment. One instance for the whole test run.
 * Also runs scripts with the PHP CLI in the same environment (cron jobs).
 * The built-in server ignores .htaccess: old pages are called as .php files, new routes go through
 * router.php to web/index.php like the fallback rule in .htaccess.
 */
final class WebServer
{
    private static ?self $instance = null;

    /** @var resource */
    private $process;
    public readonly string $url;
    private readonly string $errorLog;
    private readonly string $root;
    /** @var list<string> */
    private readonly array $phpSettings;
    /** @var array<string, string> */
    private readonly array $env;
    private int $logOffset = 0;

    private function __construct()
    {
        $port = self::freePort();
        $this->url = "http://127.0.0.1:$port/";
        $this->errorLog = tempnam(sys_get_temp_dir(), 'wkstats-php-errors-');
        $this->root = dirname(__DIR__, 2);
        $db = TestEnv::database();

        // Same error settings as production (E_ALL & ~E_DEPRECATED), but shown in the output so tests see them
        $this->phpSettings = [
            '-d', 'display_errors=1',
            '-d', 'html_errors=0',
            '-d', 'error_reporting=' . (E_ALL & ~E_DEPRECATED),
            '-d', 'log_errors=1',
            '-d', 'error_log=' . $this->errorLog,
            '-d', 'variables_order=EGPCS',
            '-d', 'short_open_tag=0',
            // No APCu cache: cached counts would survive the database reset between test classes
            '-d', 'apc.enabled=0',
        ];

        // Every value the code reads is set, so a local .env can't fill in anything (Dotenv doesn't overwrite)
        $this->env = [
            'DB_HOST' => $db['host'],
            'DB_PORT' => (string)$db['port'],
            'DB_USER' => $db['user'],
            'DB_PASS' => $db['pass'],
            'DB_NAME' => $db['name'],
            'DB_SSL' => '0',
            'MAILER_DSN' => 'null://null',
            'COUNTING' => '1',
            'COOLIFY_URL' => $this->url,
            // Fake Webkicks in tests/Support/router.php instead of the real servers
            'WEBKICKS_FETCH_URL' => $this->url . '__webkicks/{server}/',
            // Several workers: a page that asks the fake Webkicks sends a request to this same server
            'PHP_CLI_SERVER_WORKERS' => '4',
        ];

        $cmd = [PHP_BINARY, ...$this->phpSettings, '-S', "127.0.0.1:$port", '-t', "{$this->root}/web", __DIR__ . '/router.php'];
        $this->process = proc_open($cmd, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, "{$this->root}/web", $this->env)
            ?: throw new \RuntimeException('Could not start the test web server');
        for ($i = 0; $i < 50; $i++) {
            if (@fsockopen('127.0.0.1', $port)) {
                register_shutdown_function(fn () => proc_terminate($this->process));
                return;
            }
            usleep(100_000);
        }
        throw new \RuntimeException("Test web server did not start on port $port");
    }

    public static function get(): self
    {
        return self::$instance ??= new self();
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0') ?: throw new \RuntimeException('No free port');
        $port = (int)substr((string)strrchr((string)stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        return $port;
    }

    /**
     * Run a script (path relative to the project root) with the PHP CLI in the test environment.
     *
     * @param list<string> $args
     * @return array{0: int, 1: string} exit code, output (stdout and stderr)
     */
    public function runCli(string $script, array $args = []): array
    {
        $cmd = [PHP_BINARY, ...$this->phpSettings, "{$this->root}/$script", ...$args];
        $process = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->root, $this->env)
            ?: throw new \RuntimeException("Could not run $script");
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        return [proc_close($process), $output];
    }

    /** PHP errors logged since the last call (warnings, uncaught exceptions, error_log() calls of the app). */
    public function newErrors(): string
    {
        clearstatcache();
        $content = (string)file_get_contents($this->errorLog);
        $new = substr($content, $this->logOffset);
        $this->logOffset = strlen($content);
        return $new;
    }
}
