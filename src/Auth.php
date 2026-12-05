<?php

declare(strict_types=1);

namespace WkStats;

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

    /** Check nickname and password and log in. Returns null on success, otherwise the message to show. */
    public function attempt(string $nick, string $password): ?string
    {
        $account = $this->db->one("SELECT * FROM `userData` WHERE `u_nick`=? LIMIT 1", [$nick]);

        if ($account === null || $account['u_login_locked_until'] > time()) {
            // Unknown or locked: the password is not checked at all (no guessing during the lock), but the time is the same
            // @phpstan-ignore function.resultUnused (only called for its running time)
            password_verify($password, self::DUMMY_HASH);
            return self::ERROR;
        }
        if (!password_verify($password, $account['u_pass'])) {
            $failures = $account['u_login_failures'] + 1;
            if ($failures >= self::MAX_FAILURES) {
                $this->db->query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=? WHERE `u_id`=?", [time() + self::LOCK_SECONDS, $account['u_id']]);
            } else {
                $this->db->query("UPDATE `userData` SET `u_login_failures`=? WHERE `u_id`=?", [$failures, $account['u_id']]);
            }
            return self::ERROR;
        }
        if ($account['u_banned'] === 1) {
            // Only shown with the correct password, so it reveals nothing to someone guessing
            return self::BANNED;
        }

        if ($account['u_login_failures'] > 0 || $account['u_login_locked_until'] !== null) {
            $this->db->query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=NULL WHERE `u_id`=?", [$account['u_id']]);
        }
        if (Password::needsRehash($account['u_pass'])) {
            $this->db->query("UPDATE `userData` SET `u_pass` = ? WHERE `u_id` = ?", [Password::hash($password), $account['u_id']]);
        }
        // u_lastnews as it was at login: the "Neue News" notice on the start page stays for the whole session
        Session::login($account['u_id'], ['u_lastnews' => $account['u_lastnews']]);
        return null;
    }

}
