<?php

namespace WkStats;

/** Logging in with nickname and password (login box in the sidebar) and starting the login session. */
final class Auth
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

    /** Check nickname and password and log in. Returns null on success, otherwise the message to show. */
    public static function attempt(string $nick, string $password): ?string
    {
        $account = Database::fetch(Database::query("SELECT * FROM `userData` WHERE `u_nick`=? LIMIT 1", [$nick])) ?: null;

        if ($account === null || (int)$account['u_login_locked_until'] > time()) {
            // Unknown or locked: the password is not checked at all (no guessing during the lock), but the time is the same
            password_verify($password, self::DUMMY_HASH);
            return self::ERROR;
        }
        if (!password_verify($password, $account['u_pass'])) {
            $failures = (int)$account['u_login_failures'] + 1;
            if ($failures >= self::MAX_FAILURES) {
                Database::query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=? WHERE `u_id`=?", [time() + self::LOCK_SECONDS, $account['u_id']]);
            } else {
                Database::query("UPDATE `userData` SET `u_login_failures`=? WHERE `u_id`=?", [$failures, $account['u_id']]);
            }
            return self::ERROR;
        }
        if ((int)$account['u_banned'] === 1) {
            // Only shown with the correct password, so it reveals nothing to someone guessing
            return self::BANNED;
        }

        if ((int)$account['u_login_failures'] > 0 || $account['u_login_locked_until'] !== null) {
            Database::query("UPDATE `userData` SET `u_login_failures`=0, `u_login_locked_until`=NULL WHERE `u_id`=?", [$account['u_id']]);
        }
        if (Password::needsRehash($account['u_pass'])) {
            Database::query("UPDATE `userData` SET `u_pass` = ? WHERE `u_id` = ?", [Password::hash($password), $account['u_id']]);
        }
        self::start($account);
        return null;
    }

    /**
     * Start the login session for an account row (u_id, u_nick, u_server, u_chat, u_lastnews), e.g. after a
     * successful attempt() or right after registration.
     *
     * @param array<string, mixed> $account
     */
    public static function start(array $account): void
    {
        Session::start(false);
        // New session ID on login, so a session ID planted before login (session fixation) becomes useless
        session_regenerate_id(true);
        Session::deleteLegacyCookie();
        $_SESSION['angemeldet'] = true;
        $_SESSION['u_id'] = $account['u_id'];
        $_SESSION['u_nick'] = $account['u_nick'];
        $_SESSION['u_server'] = $account['u_server'];
        $_SESSION['u_chat'] = $account['u_chat'];
        $_SESSION['u_lastnews'] = $account['u_lastnews'];
    }
}
