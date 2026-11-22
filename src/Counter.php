<?php

namespace WkStats;

/**
 * Counting a login in a chat (/__count.php, embedded by the chats). The only place that writes logins:
 * one row in `logins` per call from a chat; every statistic is counted from these rows.
 */
final class Counter
{
    /** Stored instead of the nickname when the browser sends Do-Not-Track or Global Privacy Control */
    public const ANONYMOUS = ChatStats::ANONYMOUS;
    /** The same nickname (or browser) within this time is stored, but not counted (l_valid = 0) */
    public const DELAY = 30 * 60;

    /**
     * Chat and nickname from the address of the chat frame, e.g. https://server1.webkicks.de/kaffee/chat_st/Nick/
     * ("guest_st" for guests, also "…stream/"). Null if it isn't a chat address.
     *
     * @return array{server: int, chat: string, guest: bool, user: string}|null
     */
    public static function parse(string $referrer): ?array
    {
        if (!preg_match('%https?://server([0-4])\.webkicks\.de/(' . Accounts::CHAT_NAME . ')/(?:(guest)|chat)?_?st(?:ream)?/([0-9A-Za-z_]{2,20})/%', $referrer, $m)) {
            return null;
        }
        return ['server' => (int)$m[1], 'chat' => $m[2], 'guest' => $m[3] !== '', 'user' => $m[4]];
    }

    /**
     * Store the login. Counted (valid) unless the same nickname was counted within DELAY, or this browser
     * ($lastCounted: when it was last counted for this chat) was. Returns whether it was counted, or null if
     * no account (that isn't banned) belongs to the chat; then nothing is stored.
     */
    public static function record(int $server, string $chat, bool $guest, string $user, ?int $lastCounted): ?bool
    {
        $account = Database::fetch(Database::query("SELECT `u_id` FROM `userData` WHERE `u_server` = ? AND `u_chat` = ? AND `u_banned` = 0", [$server, $chat]));
        if ($account === false) {
            return null;
        }
        $id = (int)$account['u_id'];
        $recent = $user !== self::ANONYMOUS && Database::fetch(Database::query(
            "SELECT 1 FROM `logins` WHERE `l_u_id` = ? AND `l_user` = ? AND `l_timestamp` >= NOW() - INTERVAL " . self::DELAY . " SECOND LIMIT 1",
            [$id, $user],
        )) !== false;
        $valid = !$recent && ($lastCounted === null || time() >= $lastCounted + self::DELAY);
        Database::query(
            "INSERT INTO `logins` (`l_user`,`l_gast`,`l_server`,`l_cid`,`l_u_id`,`l_valid`) VALUES (?,?,?,?,?,?)",
            [$user, (int)$guest, $server, $chat, $id, (int)$valid],
        );
        return $valid;
    }
}
