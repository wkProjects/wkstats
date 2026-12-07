<?php

declare(strict_types=1);

namespace WkStats;

use function Symfony\Component\Clock\now;

/** Logging in with nickname and password (login box in the sidebar) and starting the login session. */
final readonly class Auth
{
    /** After this many wrong passwords the account is locked for LOCK_SECONDS. Per account, because behind the proxy there is no reliable client IP. */
    public const MAX_FAILURES = 5;
    public const LOCK_SECONDS = 15 * 60;
    /**
     * Argon2id hash of a random, unknown password with the same parameters as Password::ARGON_PARAMS. Checked for
     * unknown nicknames and locked accounts, so every attempt takes the same time.
     */
    private const DUMMY_HASH = '$argon2id$v=19$m=16384,t=6,p=4$L1l2MUZwMWRKdFVid0Q5Zw$Z7ZTWua1B96St5P7ECqLdtgQokuebH2THO/IQRVYmtw';
    /** One message for unknown nickname, wrong password and lock, so nobody can find out which nicknames exist */
    public const ERROR = 'Nickname oder Passwort ist falsch. Nach mehreren Fehlversuchen ist der Login für 15 Minuten gesperrt.';
    public const BANNED = 'Du bist gebannt!';

    public function __construct(private Database $db)
    {
    }

    /** Check nickname and password and log in to $session. Returns null on success, otherwise the message to show. */
    public function attempt(string $nick, string $password, Session $session): ?string
    {
        $account = $this->db->one("SELECT * FROM `userData` WHERE `u_nick`=? LIMIT 1", [$nick]);

        if ($account === null || !$this->countAttempt($account['u_id'])) {
            // Unknown or locked: the password is not checked at all (no guessing during the lock), but the time is the same
            // @phpstan-ignore function.resultUnused (only called for its running time)
            password_verify($password, self::DUMMY_HASH);
            return self::ERROR;
        }
        if (!password_verify($password, $account['u_pass'])) {
            return self::ERROR;   // already counted
        }
        // The attempt was counted as a failure before the check: undo that (also for banned accounts)
        $this->db->query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=NULL WHERE `u_id`=?", [$account['u_id']]);
        if ($account['u_banned'] === 1) {
            // Only shown with the correct password, so it reveals nothing to someone guessing
            return self::BANNED;
        }

        if (Password::needsRehash($account['u_pass'])) {
            // Only over the hash just checked: a password changed meanwhile (UCP, reset link) stays
            $this->db->query("UPDATE `userData` SET `u_pass` = ? WHERE `u_id` = ? AND `u_pass` = ?", [Password::hash($password), $account['u_id'], $account['u_pass']]);
        }
        // u_lastnews as it was at login: the "Neue News" notice on the start page stays for the whole session
        $session->login($account['u_id'], ['u_lastnews' => $account['u_lastnews']]);
        return null;
    }

    /**
     * Counts an attempt as a failure before the password is checked, and locks the account with the
     * MAX_FAILURES-th. False if it is locked: then the password must not be checked. Counting first, with the
     * account row locked, means attempts sent at the same time can't all see the same count: at most
     * MAX_FAILURES passwords are checked before the lock, however many arrive at once. A lock that is over
     * starts the count again.
     */
    private function countAttempt(int $id): bool
    {
        return $this->db->transaction(function () use ($id): bool {
            $row = $this->db->one("SELECT `u_login_failures`,`u_login_locked_until` FROM `userData` WHERE `u_id`=? FOR UPDATE", [$id]);
            if ($row === null || $row['u_login_locked_until'] > now()->getTimestamp()) {
                return false;
            }
            $failures = ($row['u_login_locked_until'] === null ? $row['u_login_failures'] : 0) + 1;
            $this->db->query(
                "UPDATE `userData` SET `u_login_failures`=?, `u_login_locked_until`=? WHERE `u_id`=?",
                [$failures, $failures >= self::MAX_FAILURES ? now()->getTimestamp() + self::LOCK_SECONDS : null, $id],
            );
            return true;
        });
    }
}
