<?php

namespace WkStats;

use DateInterval;
use DateTimeImmutable;

/** Figures for the public Mediadaten page: counts over all chats, per Webkicks server. */
final class MediaStats
{
    /** The first counted login; the start for "exists since" and the per-day averages. */
    private const FIRST_LOGIN = '2009-06-22T14:00:00+0200';

    /** Servers with their own column; rows for other servers in `stats` are ignored. */
    private const SERVERS = [1, 2, 3, 4];

    /** How long wkstats has existed. */
    public static function age(?DateTimeImmutable $now = null): DateInterval
    {
        return (new DateTimeImmutable(self::FIRST_LOGIN))->diff($now ?? new DateTimeImmutable());
    }

    /**
     * One column per server, the total first. Shares in percent (one decimal), averages rounded.
     *
     * @return list<array{label: string, chats: int, logins: int, regs: int, guests: int, regsPct: float, guestsPct: float,
     *                    perChat: float, regsPerChat: float, guestsPerChat: float, perDay: float, regsPerDay: float, guestsPerDay: float}>
     */
    public static function columns(?int $now = null): array
    {
        $sums = array_fill_keys([0, ...self::SERVERS], ['chats' => 0, 'logins' => 0, 'regs' => 0, 'guests' => 0]);
        $result = Database::query("SELECT `s_server`, `s_chats`, `s_logins`, `s_rlogins`, `s_glogins` FROM `stats`");
        while ($row = Database::fetch($result)) {
            $server = (int)$row['s_server'];
            if (!in_array($server, self::SERVERS, true)) {
                continue;
            }
            foreach ([$server, 0] as $column) {
                $sums[$column]['chats'] += (int)$row['s_chats'];
                $sums[$column]['logins'] += (int)$row['s_logins'];
                $sums[$column]['regs'] += (int)$row['s_rlogins'];
                $sums[$column]['guests'] += (int)$row['s_glogins'];
            }
        }

        $days = intdiv(($now ?? time()) - (new DateTimeImmutable(self::FIRST_LOGIN))->getTimestamp(), 86400);
        $columns = [];
        foreach ($sums as $column => $s) {
            $columns[] = [
                'label' => $column === 0 ? 'Total' : "Server $column",
                ...$s,
                'regsPct' => round(self::ratio($s['regs'], $s['logins']) * 100, 1),
                'guestsPct' => round(self::ratio($s['guests'], $s['logins']) * 100, 1),
                'perChat' => round(self::ratio($s['logins'], $s['chats'])),
                'regsPerChat' => round(self::ratio($s['regs'], $s['chats'])),
                'guestsPerChat' => round(self::ratio($s['guests'], $s['chats'])),
                'perDay' => round(self::ratio($s['logins'], $days)),
                'regsPerDay' => round(self::ratio($s['regs'], $days)),
                'guestsPerDay' => round(self::ratio($s['guests'], $days)),
            ];
        }
        return $columns;
    }

    /**
     * Logins per day in the previous and the current month, for the chart (Chart.js, web/scripts/mediadaten.js).
     * Days after today and after the end of a month are null, so the line stops there.
     *
     * @return array{labels: list<int>, prev: array{label: string, data: list<?int>}, cur: array{label: string, data: list<?int>}}
     */
    public static function chart(?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable();
        $current = $now->modify('first day of this month')->setTime(0, 0);
        $previous = $current->modify('-1 month');
        return [
            'labels' => range(1, 31),
            'prev' => ['label' => Format::monthName($previous), 'data' => self::loginsPerDay($previous, (int)$previous->format('t'))],
            'cur' => ['label' => Format::monthName($current), 'data' => self::loginsPerDay($current, (int)$now->format('j'))],
        ];
    }

    /** @return list<?int> 31 values: logins on day 1–$lastDay of $month, null after that */
    private static function loginsPerDay(DateTimeImmutable $month, int $lastDay): array
    {
        $values = array_fill(1, 31, null);
        for ($d = 1; $d <= $lastDay; $d++) {
            $values[$d] = 0;
        }
        $result = Database::query("SELECT `day`, `logins` FROM `statsMonth` WHERE `day` LIKE ?", [$month->format('Y_m') . '_%']);
        while ($row = Database::fetch($result)) {
            $d = (int)explode('_', $row['day'])[2];
            if ($d >= 1 && $d <= $lastDay) {
                $values[$d] = (int)$row['logins'];
            }
        }
        return array_values($values);
    }

    /** $a / $b, or 0 when $b is 0 (a server without chats or logins). */
    private static function ratio(int $a, int $b): float
    {
        return $b ? $a / $b : 0.0;
    }
}
