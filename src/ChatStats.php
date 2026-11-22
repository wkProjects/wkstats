<?php

namespace WkStats;

/**
 * Login numbers of one chat: valid logins split into registered users and guests, and the registered
 * users who logged in most. Used by the statistics pages and the sidebar. Times are Unix timestamps;
 * a range is [from, to), either end may be open. The queries use the index chat_stats
 * (l_u_id, l_valid, l_gast, l_timestamp, l_user), so they only read the index.
 */
final class ChatStats
{
    /** Shown instead of the nickname when the browser sent Do-Not-Track/GPC (web/__count.php) */
    public const ANONYMOUS = '- anonym -';

    /** @var array<string, array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float}> */
    private static array $counts = [];

    /**
     * Valid logins in the range. Same arguments, same request: computed once (the sidebar and the
     * statistics page both show today's and the overall numbers).
     *
     * @return array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float}
     */
    public static function counts(int $userId, ?int $from = null, ?int $to = null): array
    {
        return self::$counts["$userId|$from|$to"] ??= self::split(Database::query(
            "SELECT l_gast, COUNT(*) AS total FROM `logins` WHERE l_valid = 1 AND l_u_id = ?" . self::range($from, $to) . " GROUP BY l_gast",
            array_merge([$userId], self::rangeParams($from, $to)),
        )->fetchAll());
    }

    /**
     * Registered users with the most valid logins in the range, most first. Anonymous logins are left out.
     *
     * @return list<array{place: int, nick: string, logins: int}>
     */
    public static function topUsers(int $userId, int $limit, ?int $from = null, ?int $to = null): array
    {
        $rows = Database::query(
            "SELECT l_user, COUNT(*) AS total FROM `logins`
             WHERE l_valid = 1 AND l_u_id = ? AND l_gast = 0 AND l_user <> ?" . self::range($from, $to) . "
             GROUP BY l_user ORDER BY total DESC, l_user LIMIT " . max(1, $limit),
            array_merge([$userId, self::ANONYMOUS], self::rangeParams($from, $to)),
        )->fetchAll();
        $top = [];
        foreach ($rows as $i => $row) {
            $top[] = ['place' => $i + 1, 'nick' => (string)$row['l_user'], 'logins' => (int)$row['total']];
        }
        return $top;
    }

    /** Share of $part in $total in percent, 0 if there is nothing. */
    public static function percent(int $part, int $total, int $precision = 1): float
    {
        return $total > 0 ? round($part / $total * 100, $precision) : 0.0;
    }

    private static function range(?int $from, ?int $to): string
    {
        return ($from === null ? '' : ' AND l_timestamp >= FROM_UNIXTIME(?)') . ($to === null ? '' : ' AND l_timestamp < FROM_UNIXTIME(?)');
    }

    /** @return list<int> */
    private static function rangeParams(?int $from, ?int $to): array
    {
        return array_values(array_filter([$from, $to], fn (?int $t): bool => $t !== null));
    }

    /**
     * @param list<array<string, mixed>> $rows count per l_gast
     * @return array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float}
     */
    private static function split(array $rows): array
    {
        $regs = $guests = 0;
        foreach ($rows as $row) {
            if ($row['l_gast']) {
                $guests = (int)$row['total'];
            } else {
                $regs = (int)$row['total'];
            }
        }
        $all = $regs + $guests;
        return [
            'all' => $all,
            'regs' => $regs,
            'guests' => $guests,
            'regsPct' => self::percent($regs, $all),
            'guestsPct' => self::percent($guests, $all),
        ];
    }
}
