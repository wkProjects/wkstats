<?php

namespace WkStats;

final class Toplist
{
    /** The toplist and the per-day averages cover this many days. */
    public const DAYS = 90;

    /** Seconds the toplist may be old. */
    public const TTL = 300;

    /**
     * The most active visible chats of the last DAYS days, most logins first.
     * Two plain queries (top chats, then their totals) instead of a subquery per chat.
     *
     * url: the chat's login page; title and name fall back to "serverX / chat". Not escaped (templates escape).
     *
     * @return list<array{u_id: int, url: string, title: string, name: string, logins: int, avg_daily_logins: float, total_logins: int}>
     */
    public static function top(int $limit = 10): array
    {
        return Cache::remember("toplist:$limit", self::TTL, function () use ($limit): array {
            $result = Database::query(
                "SELECT u.u_id, u.u_server, u.u_chat, u.u_page, u.u_title, u.u_name, t.logins
                 FROM (SELECT l_u_id, COUNT(*) AS logins FROM logins
                       WHERE l_timestamp >= NOW() - INTERVAL " . self::DAYS . " DAY AND l_valid = 1
                       GROUP BY l_u_id) t
                 JOIN userData u ON u.u_id = t.l_u_id
                 WHERE u.u_invisible = 0
                 ORDER BY t.logins DESC
                 LIMIT " . (int)$limit
            );
            $entries = [];
            while ($row = Database::fetch($result)) {
                $entries[(int)$row['u_id']] = [
                    'u_id' => (int)$row['u_id'],
                    'url' => self::chatLink($row['u_server'], $row['u_chat'], $row['u_page']),
                    'title' => self::label($row['u_server'], $row['u_chat'], $row['u_title']),
                    'name' => self::label($row['u_server'], $row['u_chat'], $row['u_name']),
                    'logins' => (int)$row['logins'],
                    'avg_daily_logins' => (int)$row['logins'] / self::DAYS,
                    'total_logins' => 0,
                ];
            }
            if ($entries !== []) {
                $ids = array_keys($entries);
                $totals = Database::query(
                    "SELECT l_u_id, COUNT(*) AS total FROM logins WHERE l_valid = 1 AND l_u_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") GROUP BY l_u_id",
                    $ids
                );
                while ($row = Database::fetch($totals)) {
                    $entries[(int)$row['l_u_id']]['total_logins'] = (int)$row['total'];
                }
            }
            return array_values($entries);
        });
    }

    /** Login page of the chat: its own URL if set and valid, otherwise the Webkicks address. Not escaped. */
    public static function chatLink($server, $chat, $page = ""): string
    {
        $page = Url::safe($page);
        return $page !== "" ? $page : "https://server" . (int)$server . ".webkicks.de/" . rawurlencode($chat) . "/";
    }

    /** Title or name the chat owner set in the UCP, otherwise "serverX / chat". Not escaped. */
    public static function label($server, $chat, $value = ""): string
    {
        return (string)$value !== "" ? (string)$value : "server$server / $chat";
    }
}
