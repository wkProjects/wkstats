<?php

declare(strict_types=1);

namespace WkStats\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use WkStats\App;

use function Symfony\Component\Clock\now;

/**
 * Processes the password reset requests queued by /passwort (PasswordController): looks up the account,
 * creates a one-time token (only its SHA-256 hash is stored) and mails the link. Run it every minute.
 */
#[AsCommand('cron:password-resets', 'Verschickt die angeforderten Links zum Zurücksetzen des Passworts')]
final class PasswordResetsCommand
{
    /** Link valid for 1 hour */
    private const VALIDITY = 60 * 60;
    /** No new mail while a link is younger than 10 minutes */
    private const RESEND_AFTER = 10 * 60;
    /** Requests per run, so a flood can't make one run endless */
    private const BATCH_SIZE = 100;

    public function __construct(private readonly App $app)
    {
    }

    public function __invoke(OutputInterface $output): int
    {
        $siteUrl = $this->app->siteUrl;
        if ($siteUrl === '') {
            error_log("cron:password-resets: neither COOLIFY_URL nor DDEV_PRIMARY_URL is set, no reset mails sent");
            return Command::FAILURE;
        }

        $db = $this->app->db;
        // One run at a time: a run that takes longer than a minute (slow mail server) must not process its requests
        // again in the next one, whose second link would make the first mail's link useless. Server-wide, so with
        // the database in the name.
        $lock = $db->value("SELECT CONCAT(DATABASE(), '.password-resets')");
        if ($db->value('SELECT GET_LOCK(?, 0)', [$lock]) !== 1) {
            $output->writeln('Ein anderer Lauf ist noch nicht fertig.', OutputInterface::VERBOSITY_VERBOSE);
            return Command::SUCCESS;
        }
        try {
            [$sent, $failed] = $this->process($siteUrl);
        } finally {
            $db->value('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        // Quiet when there was nothing to do: it runs every minute
        if ($sent > 0) {
            $output->writeln("$sent Mail(s) verschickt.");
        }
        if ($failed > 0) {
            $output->writeln("$failed Mail(s) nicht verschickt, siehe Fehlerlog.");
            return Command::FAILURE;
        }
        return Command::SUCCESS;
    }

    /** @return array{int, int} mails sent, mails that failed */
    private function process(string $siteUrl): array
    {
        $db = $this->app->db;
        $requests = $db->all("SELECT `r_id`,`r_login` FROM `resetRequests` ORDER BY `r_id` LIMIT " . self::BATCH_SIZE);
        $done = [];
        $sent = 0;
        $failed = 0;
        foreach ($requests as $request) {
            // Remove first: a request is processed once. If its mail fails, the user can ask again right away (below).
            $db->query("DELETE FROM `resetRequests` WHERE `r_id`=?", [$request['r_id']]);

            $login = trim($request['r_login']);
            $key = mb_strtolower($login);
            if ($login === '' || isset($done[$key])) {
                continue;   // same nickname/address requested several times in this batch
            }
            $done[$key] = true;

            $column = str_contains($login, '@') ? 'u_mail' : 'u_nick';
            $account = $db->one("SELECT `u_id`,`u_nick`,`u_mail`,`u_reset_expires` FROM `userData` WHERE `$column`=? AND `u_mail`!=''", [$login]);
            if ($account === null) {
                continue;
            }
            // A link was sent less than RESEND_AFTER ago: don't send another one
            if ($account['u_reset_expires'] !== null && $account['u_reset_expires'] - self::VALIDITY + self::RESEND_AFTER > now()->getTimestamp()) {
                continue;
            }
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            // Only while the account still has the address read above: changing it in the UCP ends the reset links,
            // and a link mailed to the old address afterwards would undo that. Compared exactly, as the UCP does.
            $stored = $db->query(
                "UPDATE `userData` SET `u_reset_hash`=?, `u_reset_expires`=? WHERE `u_id`=? AND `u_mail` COLLATE utf8mb4_bin = ?",
                [$hash, now()->getTimestamp() + self::VALIDITY, $account['u_id'], $account['u_mail']],
            )->rowCount() === 1;
            if (!$stored) {
                continue;
            }
            $text = "Hallo {$account['u_nick']},\n\n"
                . "für deinen Account auf {$siteUrl} wurde ein neues Passwort angefordert.\n"
                . "Über diesen Link kannst du innerhalb der nächsten Stunde ein neues Passwort festlegen:\n\n"
                . $siteUrl . $this->app->path('password_form', ['token' => $token]) . "\n\n"
                . "Der Link funktioniert nur einmal. Wenn du kein neues Passwort angefordert hast, kannst du diese Mail ignorieren – dein bisheriges Passwort bleibt gültig.";
            try {
                $this->app->mail->send($account['u_mail'], "Neues Passwort für wkstats.de", $text);
                $sent++;
            } catch (\Throwable $e) {
                error_log("cron:password-resets: mail for u_id {$account['u_id']} failed: " . $e->getMessage());
                $failed++;
                // Nobody got the link: remove it, so the RESEND_AFTER wait doesn't stop a new request (unless
                // something replaced it meanwhile)
                $db->query("UPDATE `userData` SET `u_reset_hash`=NULL, `u_reset_expires`=NULL WHERE `u_id`=? AND `u_reset_hash`=?", [$account['u_id'], $hash]);
            }
        }
        return [$sent, $failed];
    }
}
