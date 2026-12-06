<?php

declare(strict_types=1);

namespace WkStats;

/** Lookups on registered chats (table userData). */
final readonly class Accounts
{
    /**
     * A Webkicks chat name, the CID in https://serverX.webkicks.de/CID/. Registration and the counting
     * script (__count.php) use it; userData has the same rule as a CHECK constraint (chat_name).
     */
    public const CHAT_NAME = '[a-zA-Z0-9_\-]{2,20}';

    /**
     * What the forms say about a value another account already has, by unique key of userData. The forms check
     * first; the keys catch what two requests at the same time both got past the check with (DuplicateKeyException).
     * Like the keys, the checks ignore case: Webkicks chat names are case-insensitive, and so are e-mail addresses
     * in practice.
     */
    public const TAKEN = [
        'nick' => 'Der Nickname ist bereits vergeben.',
        'mail' => 'Diese E-Mail-Adresse wird bereits verwendet.',
        'chat' => 'Für diesen Chat gibt es schon einen Account.',
    ];

    /**
     * The chat from what someone entered at registration: the bare name, or the chat's address with or
     * without "https://", the server, slashes around it and a trailing path ("server1.webkicks.de/kaffee/chat_st/").
     * The name in lower case, as Webkicks creates chats (see webkicks.md).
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
        return preg_match('/^' . self::CHAT_NAME . '$/D', $name) ? ['server' => $server, 'name' => strtolower($name)] : null;
    }

    public function __construct(private Database $db)
    {
    }

    public function chatExists(int $server, string $chat): bool
    {
        return $this->db->exists("SELECT 1 FROM `userData` WHERE `u_server`=? AND `u_chat`=? LIMIT 1", [$server, $chat]);
    }

    public function nickExists(string $nick): bool
    {
        return $this->db->exists("SELECT 1 FROM `userData` WHERE `u_nick`=? LIMIT 1", [$nick]);
    }

    public function mailInUse(string $mail): bool
    {
        // No address is not "already in use" (the e-mail address is optional)
        return $mail !== '' && $this->db->exists("SELECT 1 FROM `userData` WHERE `u_mail`=? LIMIT 1", [$mail]);
    }

    /**
     * Anonymise all logins counted for this account: only server, guest status and time remain
     * (for the overall statistics on /mediadaten). Promised on the Datenschutz page.
     */
    public function anonymizeLogins(int $id): void
    {
        $this->db->query("UPDATE `logins` SET `l_u_id`=0,`l_cid`='',`l_user`='' WHERE `l_u_id`=?", [$id]);
    }

    /** Delete an account and anonymise its logins, in one transaction. Used by the UCP and cron:cleanup-chats. */
    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->db->query("DELETE FROM `userData` WHERE `u_id`=?", [$id]);
            $this->anonymizeLogins($id);
        });
    }
}
