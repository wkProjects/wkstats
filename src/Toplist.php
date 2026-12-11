<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Database;
use WkProjects\WebCore\Url;

/** The most active visible chats (/topliste). */
final readonly class Toplist
{
    /** The toplist and the per-day averages cover this many days. */
    public const DAYS = 90;

    /** Seconds the toplist may be old. */
    public const TTL = 300;

    public function __construct(private Database $db)
    {
    }

    /**
     * The most active visible chats of the last DAYS days, most logins first.
     * Two plain queries (top chats, then their totals) instead of a subquery per chat.
     *
     * url: the chat's login page; title and name fall back to "serverX / chat". Not escaped (templates escape).
     *
     * @return list<array{u_id: int, url: string, title: string, name: string, logins: int, avg_daily_logins: float, total_logins: int}>
     */
    public function top(int $limit = 10): array
    {
        return Cache::remember("toplist:$limit", self::TTL, function () use ($limit): array {
            $rows = $this->db->all(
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
            foreach ($rows as $row) {
                $id = (int)$row['u_id'];
                $server = (int)$row['u_server'];
                $chat = (string)$row['u_chat'];
                $entries[$id] = [
                    'u_id' => $id,
                    'url' => self::chatLink($server, $chat, (string)$row['u_page']),
                    'title' => self::label($server, $chat, (string)$row['u_title']),
                    'name' => self::label($server, $chat, (string)$row['u_name']),
                    'logins' => (int)$row['logins'],
                    'avg_daily_logins' => (float)((int)$row['logins'] / self::DAYS),
                    'total_logins' => 0,
                ];
            }
            if ($entries !== []) {
                $ids = array_keys($entries);
                $totals = $this->db->all(
                    "SELECT l_u_id, COUNT(*) AS total FROM logins WHERE l_valid = 1 AND l_u_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") GROUP BY l_u_id",
                    $ids
                );
                foreach ($totals as $row) {
                    if (isset($entries[(int)$row['l_u_id']])) {
                        $entries[(int)$row['l_u_id']]['total_logins'] = (int)$row['total'];
                    }
                }
            }
            return array_values($entries);
        });
    }

    /** Login page of the chat: its own URL if set and valid, otherwise the Webkicks address. Not escaped. */
    public static function chatLink(int|string $server, string $chat, string $page = ""): string
    {
        $page = Url::safe($page);
        return $page !== "" ? $page : "https://server" . (int)$server . ".webkicks.de/" . rawurlencode($chat) . "/";
    }

    /** Title or name the chat owner set in the UCP, otherwise "serverX / chat". Not escaped. */
    public static function label(int|string $server, string $chat, string $value = ""): string
    {
        return $value !== "" ? $value : "server$server / $chat";
    }
}
