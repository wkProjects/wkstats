<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Database;
use wkprojects\wkapi\ChatName;

use function Symfony\Component\Clock\now;

/**
 * Counting a login in a chat (/__count.php, embedded by the chats). The only place that writes logins:
 * one row in `logins` per call from a chat; every statistic is counted from these rows.
 */
final readonly class Counter
{
    /**
     * Within this time after a counted login, the same nickname (or browser) is stored, but not counted
     * (l_valid = 0). Only counted logins start it: someone who comes back every 20 minutes is counted every
     * 40, not only once.
     */
    public const DELAY = 30 * 60;

    public function __construct(private Database $db)
    {
    }

    /**
     * Chat and nickname from the address of the chat frame, e.g. https://server1.webkicks.de/kaffee/chat_st/Nick/
     * ("guest_st" for guests, also "…stream/"). The chat in lower case, whatever the address has (see webkicks.md).
     * Null if it isn't a chat address.
     *
     * @return array{server: int, chat: string, guest: bool, user: string}|null
     */
    public static function parse(string $referrer): ?array
    {
        if (!preg_match('%https?://server(' . Webkicks::serverPattern() . ')\.webkicks\.de/(' . ChatName::PATTERN . ')/(?:(guest)|chat)?_?st(?:ream)?/([0-9A-Za-z_]{2,20})/%', $referrer, $m)) {
            return null;
        }
        return ['server' => (int)$m[1], 'chat' => strtolower($m[2]), 'guest' => $m[3] !== '', 'user' => $m[4]];
    }

    /**
     * Store the login. Counted (valid) unless the same nickname was counted within DELAY, or this browser
     * ($lastCounted: when it was last counted for this chat) was. Returns whether it was counted, or null if
     * no account (that isn't banned) belongs to the chat; then nothing is stored.
     */
    public function record(int $server, string $chat, bool $guest, string $user, ?int $lastCounted): ?bool
    {
        // The account row stays locked until the login is stored. So logins of one chat are stored one after the
        // other, and each one's nickname check sees the one before. And deleting the account or resetting its
        // statistics, which change this row before the logins, can't run in between: a login is either stored
        // before them (and anonymised by them) or finds the account gone (or stays after the reset, as it should).
        return $this->db->transaction(function () use ($server, $chat, $guest, $user, $lastCounted): ?bool {
            // Through the unique key `chat`, so only this account's row is locked
            $id = $this->db->value("SELECT `u_id` FROM `userData` WHERE `u_server` = ? AND `u_chat` = ? AND `u_banned` = 0 FOR UPDATE", [$server, $chat]);
            if ($id === null) {
                return null;
            }
            $recent = $user !== ChatStats::ANONYMOUS && $this->db->exists(
                // Index nickname_cooldown
                "SELECT 1 FROM `logins` WHERE `l_u_id` = ? AND `l_user` = ? AND `l_valid` = 1 AND `l_timestamp` >= NOW() - INTERVAL " . self::DELAY . " SECOND LIMIT 1",
                [$id, $user],
            );
            $valid = !$recent && ($lastCounted === null || now()->getTimestamp() >= $lastCounted + self::DELAY);
            $this->db->query(
                "INSERT INTO `logins` (`l_user`,`l_gast`,`l_server`,`l_cid`,`l_u_id`,`l_valid`) VALUES (?,?,?,?,?,?)",
                [$user, (int)$guest, $server, $chat, $id, (int)$valid],
            );
            return $valid;
        });
    }
}
