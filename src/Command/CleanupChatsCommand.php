<?php

declare(strict_types=1);

namespace WkStats\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use WkStats\App;
use WkStats\CronLog;
use WkStats\Webkicks;

use function Symfony\Component\Clock\now;

/**
 * Deletes chats that no longer exist on Webkicks (HTTP 404) or are blocked ("Chat gesperrt.").
 * Network errors, timeouts and any other status are skipped, never treated as "chat gone".
 * Chats with logins in the last ACTIVE_DAYS days are never deleted: the logins come from the chat itself,
 * so it exists, whatever Webkicks answered.
 * Every line goes to the output and (except with --dry-run) to the table cron_logs (WkStats\CronLog); a run first
 * deletes the entries older than CronLog::KEEP_DAYS.
 */
#[AsCommand(self::NAME, 'Löscht Chats, die es bei Webkicks nicht mehr gibt oder die gesperrt sind')]
final class CleanupChatsCommand
{
    public const NAME = 'cron:cleanup-chats';

    /**
     * Safety net: if more chats look gone than this in one run, Webkicks is probably having
     * problems, so nothing gets deleted. Delete them with --expect if the list in the log is right.
     */
    private const MAX_DELETIONS_PER_RUN = 10;
    private const ACTIVE_DAYS = 90;
    /** Seconds per request to Webkicks */
    private const TIMEOUT = 20;

    private OutputInterface $output;
    private CronLog $cronLog;
    private bool $dryRun = false;

    public function __construct(private readonly App $app)
    {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option('Nur anzeigen, was passieren würde; nichts löschen')] bool $dryRun = false,
        #[Option('Nach Prüfung eines --dry-run: nur löschen, wenn genau so viele Chats betroffen sind, auch über dem Limit pro Lauf')] ?int $expect = null,
    ): int {
        $this->output = $output;
        $this->dryRun = $dryRun;
        $this->cronLog = new CronLog($this->app->db, self::NAME);
        if (!$dryRun) {
            $output->writeln($this->cronLog->deleteOld() . ' alte Log-Einträge gelöscht', OutputInterface::VERBOSITY_VERBOSE);
        }

        $gone = [];
        $users = $this->app->db->all("SELECT `u_id`,`u_server`,`u_chat`,
                EXISTS (SELECT 1 FROM `logins` WHERE `l_u_id` = `u_id` AND `l_timestamp` > NOW() - INTERVAL " . self::ACTIVE_DAYS . " DAY) AS `active`
            FROM `userData` ORDER BY `u_id`");
        foreach ($users as $data) {
            $url = Webkicks::fetchUrl($data['u_server'], $data['u_chat']);
            $response = Webkicks::get($url, self::TIMEOUT);
            $state = Webkicks::state($response, $data['u_chat']);
            $reason = match ($state) {
                'missing' => "404",
                'locked' => "gesperrt",
                default => null,
            };
            if ($reason !== null && $data['active']) {
                $this->log("übersprungen, $reason, aber Logins in den letzten " . self::ACTIVE_DAYS . " Tagen: $url (u_id {$data['u_id']})");
            } elseif ($reason !== null) {
                $gone[$data['u_id']] = "$url ($reason)";
            } elseif ($state === 'unknown') {
                $this->log("übersprungen, Status {$response['status']}: $url");
            }
        }

        $count = count($gone);
        $abort = match (true) {
            $expect !== null && $count !== $expect => "$count Chats wären gelöscht worden, erwartet waren $expect (--expect)",
            $expect === null && !$dryRun && $count > self::MAX_DELETIONS_PER_RUN => "$count Chats wären gelöscht worden (Limit " . self::MAX_DELETIONS_PER_RUN . "); nach Prüfung mit --dry-run: --expect=$count",
            default => null,
        };
        if ($abort !== null) {
            $this->log("ABGEBROCHEN, nichts gelöscht: $abort");
            foreach ($gone as $id => $reason) {
                $this->log("  $reason (u_id $id)");
            }
            return Command::FAILURE;
        }

        foreach ($gone as $id => $reason) {
            $this->log(($dryRun ? "würde löschen: " : "gelöscht: ") . "$reason (u_id $id)");
            if (!$dryRun) {
                $this->app->accounts->delete($id);
            }
        }
        if ($dryRun && $expect === null && $count > self::MAX_DELETIONS_PER_RUN) {
            $this->log("Mehr als " . self::MAX_DELETIONS_PER_RUN . " Chats: ein normaler Lauf bricht ab. Wenn die Liste stimmt: bin/console cron:cleanup-chats --expect=$count");
        }
        return Command::SUCCESS;
    }

    private function log(string $message): void
    {
        $line = now()->format(\DateTimeInterface::ATOM) . ($this->dryRun ? ' [dry-run] ' : ' ') . $message;
        // Raw: chat addresses must not be read as console formatting tags
        $this->output->writeln($line, OutputInterface::OUTPUT_RAW);
        if ($this->dryRun) {
            return;
        }
        $this->cronLog->write($message);
    }
}
