<?php

namespace WkStats;

/**
 * Data for the embeds that chats put on their pages (Controller\\EmbedController).
 * These URLs are requested on every page view of every chat that uses them, so they must be cheap:
 * lookup by an indexed key, one counting query, short cache.
 */
final class Embed
{
    /** Seconds the counts may be old. */
    public const TTL = 60;

    /** The public key in embed URLs. Must stay MD5(CONCAT_WS('%', nick, server, chat)) — existing embeds use it. */
    public static function key(string $nick, $server, string $chat): string
    {
        return md5($nick . '%' . $server . '%' . $chat);
    }

    /** @return array{u_id: int, u_time: int, u_name: string}|null */
    public static function account(string $key): ?array
    {
        if (!preg_match('/^[0-9a-f]{32}$/i', $key)) {
            return null;
        }
        $row = Database::fetch(Database::query("SELECT `u_id`,`u_time`,`u_name` FROM `userData` WHERE `u_embed_key` = ?", [$key]));
        return $row ? ['u_id' => (int)$row['u_id'], 'u_time' => (int)$row['u_time'], 'u_name' => (string)$row['u_name']] : null;
    }

    public static function keyOf(int $userId): ?string
    {
        $row = Database::fetch(Database::query("SELECT `u_embed_key` FROM `userData` WHERE `u_id` = ?", [$userId]));
        return $row ? $row['u_embed_key'] : null;
    }

    /**
     * Valid logins of a chat, in total and today, each split into registered users and guests.
     *
     * @return array{total: int, total_reg: int, total_guest: int, today: int, today_reg: int, today_guest: int}
     */
    public static function counts(int $userId): array
    {
        return Cache::remember("embed-counts:$userId", self::TTL, function () use ($userId): array {
            [$dayStart, $dayEnd] = [Clock::todayStart(), Clock::tomorrowStart()];
            $row = Database::fetch(Database::query(
                "SELECT COUNT(*) AS total,
                        SUM(l_gast = 0) AS total_reg,
                        SUM(l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)) AS today,
                        SUM(l_gast = 0 AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)) AS today_reg
                 FROM `logins` WHERE l_valid = 1 AND l_u_id = ?",
                [$dayStart, $dayEnd, $dayStart, $dayEnd, $userId]
            ));
            $total = (int)$row['total'];
            $today = (int)$row['today'];
            return [
                'total' => $total,
                'total_reg' => (int)$row['total_reg'],
                'total_guest' => $total - (int)$row['total_reg'],
                'today' => $today,
                'today_reg' => (int)$row['today_reg'],
                'today_guest' => $today - (int)$row['today_reg'],
            ];
        });
    }

    /**
     * Headers that let browsers and proxies keep the response as long as the counts are cached.
     *
     * @return array<string, string>
     */
    public static function cacheHeaders(): array
    {
        return ['Cache-Control' => 'public, max-age=' . self::TTL];
    }
}
