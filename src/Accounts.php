<?php

namespace WkStats;

/** Lookups on registered chats (table userData). */
final class Accounts
{
    public static function chatExists($server, $chat): bool
    {
        $result = Database::query("SELECT `u_id` FROM `userData` WHERE `u_server`=? AND `u_chat`=? LIMIT 1", [$server, $chat]);
        return Database::rows($result) == 1;
    }

    public static function nickExists($nick): bool
    {
        $result = Database::query("SELECT `u_id` FROM `userData` WHERE `u_nick`=?", [$nick]);
        return Database::rows($result) > 0;
    }

    public static function mailInUse($mail): bool
    {
        // No address is not "already in use" (the e-mail address is optional)
        if ((string)$mail === '') {
            return false;
        }
        $result = Database::query("SELECT `u_id` FROM `userData` WHERE `u_mail`=?", [$mail]);
        return Database::rows($result) > 0;
    }

    public static function nickById($id): ?string
    {
        $data = Database::fetch(Database::query("SELECT `u_nick` FROM `userData` WHERE `u_id`=? LIMIT 1", [$id]));
        return $data ? $data['u_nick'] : null;
    }

    /**
     * Anonymise all logins counted for this account: only server, guest status and time remain
     * (for the overall statistics on /mediadaten). Promised on the Datenschutz page.
     */
    public static function anonymizeLogins(int $id): void
    {
        Database::query("UPDATE `logins` SET `l_u_id`=0,`l_cid`='',`l_user`='' WHERE `l_u_id`=?", [$id]);
    }

    /** Delete an account and anonymise its logins, in one transaction. Used by the UCP and cron/cleanup_chats.php. */
    public static function delete(int $id): void
    {
        Database::transaction(function () use ($id) {
            Database::query("DELETE FROM `userData` WHERE `u_id`=?", [$id]);
            self::anonymizeLogins($id);
        });
    }
}
