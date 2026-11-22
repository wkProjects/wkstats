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
     * @return list<array{u_id: int, u_server: string, u_chat: string, u_page: string, u_title: string, u_name: string, logins: int, avg_daily_logins: float, total_logins: int}>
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
                    'u_server' => $row['u_server'],
                    'u_chat' => $row['u_chat'],
                    'u_page' => $row['u_page'],
                    'u_title' => $row['u_title'],
                    'u_name' => $row['u_name'],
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

    /** Link to a chat: its own login page if set and valid, otherwise the Webkicks page. HTML-escaped. */
    public static function chatUrl($server, $chat, $page = ""): string
    {
        return e(self::chatLink($server, $chat, $page));
    }

    /** Login page of the chat (own URL if valid, otherwise the Webkicks address), not escaped: for templates. */
    public static function chatLink($server, $chat, $page = ""): string
    {
        $page = Url::safe($page);
        return $page !== "" ? $page : "https://server" . (int)$server . ".webkicks.de/" . rawurlencode($chat) . "/";
    }

    /** HTML-escaped. */
    public static function chatTitle($server, $chat, $title = ""): string
    {
        return !empty($title) ? e($title) : e("server$server / $chat");
    }

    /** HTML-escaped. */
    public static function chatName($server, $chat, $name = ""): string
    {
        return !empty($name) ? e($name) : e("server$server / $chat");
    }
}
