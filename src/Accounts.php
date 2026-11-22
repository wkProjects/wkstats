<?php

namespace WkStats;

/** Lookups on registered chats (table userData). */
final class Accounts
{
    /**
     * A Webkicks chat name, the CID in https://serverX.webkicks.de/CID/. Registration and the counting
     * script (__count.php) use it; userData has the same rule as a CHECK constraint (chat_name).
     */
    public const CHAT_NAME = '[a-zA-Z0-9_\-]{2,20}';

    /**
     * The chat from what someone entered at registration: the bare name, or the chat's address with or
     * without "https://", the server, slashes around it and a trailing path ("server1.webkicks.de/kaffee/chat_st/").
     *
     * @return array{server: ?int, name: string}|null server: from the address, if it contains one;
     *         null if no valid chat name can be found
     */
    public static function parseChat(string $input): ?array
    {
        $input = trim($input);
        $server = null;
        if (preg_match('~^(?:https?://)?(?:server([0-9])\.)?webkicks\.de/(.*)$~i', $input, $m)) {
            $server = $m[1] !== '' ? (int)$m[1] : null;
            $input = $m[2];
        }
        $name = explode('/', trim($input, '/'))[0];
        return preg_match('/^' . self::CHAT_NAME . '$/D', $name) ? ['server' => $server, 'name' => $name] : null;
    }

    public static function chatExists(int $server, string $chat): bool
    {
        return Database::value("SELECT 1 FROM `userData` WHERE `u_server`=? AND `u_chat`=? LIMIT 1", [$server, $chat]) !== null;
    }

    public static function nickExists(string $nick): bool
    {
        return Database::value("SELECT 1 FROM `userData` WHERE `u_nick`=? LIMIT 1", [$nick]) !== null;
    }

    public static function mailInUse(string $mail): bool
    {
        // No address is not "already in use" (the e-mail address is optional)
        return $mail !== '' && Database::value("SELECT 1 FROM `userData` WHERE `u_mail`=? LIMIT 1", [$mail]) !== null;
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
