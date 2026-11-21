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
}
