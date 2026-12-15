<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Database;

use function Symfony\Component\Clock\now;

/**
 * Login numbers of one chat: valid logins split into registered users and guests, and the registered
 * users who logged in most. Used by the statistics pages, the sidebar, the embeds and the chat of the week.
 * Times are Unix timestamps; a range is [from, to). The queries use the index chat_stats
 * (l_chat_id, l_valid, l_gast, l_timestamp, l_user), so they only read the index.
 *
 * @phpstan-type Counts array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float}
 */
final class ChatStats
{
    /** Shown instead of the nickname when the browser sent Do-Not-Track/GPC (Controller\CountController) */
    public const ANONYMOUS = '- anonym -';

    /** Open end of a range (2038-01-19; TIMESTAMP columns don't go further) */
    public const FOREVER = 2147483647;
    /** Earliest start of a range: FROM_UNIXTIME(0) is NULL in MariaDB, which would match nothing */
    private const EPOCH = 1;

    /** @var array<int, array{total: Counts, today: Counts, perDay: float}> */
    private array $summaries = [];

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * All logins and today's, and the average per day over the last Toplist::DAYS days, in one query.
     * Same chat, same request: computed once (the sidebar and the statistics page both show it; App holds
     * one ChatStats per request).
     *
     * @return array{total: Counts, today: Counts, perDay: float}
     */
    public function summary(int $chatId): array
    {
        return $this->summaries[$chatId] ??= $this->loadSummary($chatId);
    }

    /** @return array{total: Counts, today: Counts, perDay: float} */
    private function loadSummary(int $chatId): array
    {
        $today = Clock::todayStart();
        $row = $this->db->one(
            "SELECT COUNT(*) AS total, SUM(l_gast = 0) AS total_regs,
                    SUM(l_timestamp >= FROM_UNIXTIME(?)) AS today,
                    SUM(l_gast = 0 AND l_timestamp >= FROM_UNIXTIME(?)) AS today_regs,
                    SUM(l_timestamp >= FROM_UNIXTIME(?)) AS recent
             FROM `logins` WHERE l_valid = 1 AND l_chat_id = ?",
            [$today, $today, now()->getTimestamp() - Toplist::DAYS * 86400, $chatId],
        ) ?? throw new \LogicException('An aggregate query always returns a row');
        return [
            'total' => self::split((int)$row['total'], (int)$row['total_regs']),
            'today' => self::split((int)$row['today'], (int)$row['today_regs']),
            'perDay' => round((int)$row['recent'] / Toplist::DAYS, 2),
        ];
    }

    /**
     * Valid logins in the range.
     *
     * @return Counts
     */
    public function counts(int $chatId, int $from, int $to = self::FOREVER): array
    {
        $row = $this->db->one(
            "SELECT COUNT(*) AS total, SUM(l_gast = 0) AS regs FROM `logins`
             WHERE l_valid = 1 AND l_chat_id = ? AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)",
            [$chatId, max(self::EPOCH, $from), $to],
        ) ?? throw new \LogicException('An aggregate query always returns a row');
        return self::split((int)$row['total'], (int)$row['regs']);
    }

    /**
     * Registered users with the most valid logins in the range, most first. Anonymous logins are left out.
     *
     * @return list<array{place: int, nick: string, logins: int}>
     */
    public function topUsers(int $chatId, int $limit, int $from, int $to = self::FOREVER): array
    {
        $rows = $this->db->all(
            "SELECT l_user, COUNT(*) AS total FROM `logins`
             WHERE l_valid = 1 AND l_chat_id = ? AND l_gast = 0 AND l_user <> ?
               AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?)
             GROUP BY l_user ORDER BY total DESC, l_user LIMIT " . max(1, $limit),
            [$chatId, self::ANONYMOUS, max(self::EPOCH, $from), $to],
        );
        $top = [];
        foreach ($rows as $i => $row) {
            $top[] = ['place' => $i + 1, 'nick' => (string)$row['l_user'], 'logins' => $row['total']];
        }
        return $top;
    }

    /** Share of $part in $total in percent, 0 if there is nothing. */
    public static function percent(int $part, int $total, int $precision = 1): float
    {
        return $total > 0 ? round($part / $total * 100, $precision) : 0.0;
    }

    /** @return Counts */
    private static function split(int $all, int $regs): array
    {
        return [
            'all' => $all,
            'regs' => $regs,
            'guests' => $all - $regs,
            'regsPct' => self::percent($regs, $all),
            'guestsPct' => self::percent($all - $regs, $all),
        ];
    }
}
