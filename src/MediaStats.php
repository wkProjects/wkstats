<?php

namespace WkStats;

use DateInterval;
use DateTimeImmutable;

/** Figures for the public Mediadaten page: counts over all chats, per Webkicks server. */
final class MediaStats
{
    /** The first counted login; the start for "exists since" and the per-day averages. */
    private const FIRST_LOGIN = '2009-06-22T14:00:00+0200';

    /** Servers with their own column; logins and accounts of other servers are ignored. */
    private const SERVERS = [1, 2, 3, 4];

    /** How long wkstats has existed. */
    public static function age(?DateTimeImmutable $now = null): DateInterval
    {
        return (new DateTimeImmutable(self::FIRST_LOGIN))->diff($now ?? new DateTimeImmutable());
    }

    /** Seconds the totals are cached: counting all logins takes seconds even from the index */
    public const TOTALS_TTL = 3600;

    /**
     * One column per server, the total first. "chats" are the accounts that exist now; the per-chat averages
     * use only their logins (logins of deleted chats are anonymised and belong to no chat any more).
     * Shares in percent (one decimal), averages rounded.
     *
     * @return list<array{label: string, chats: int, logins: int, regs: int, guests: int, regsPct: float, guestsPct: float,
     *                    perChat: float, regsPerChat: float, guestsPerChat: float, perDay: float, regsPerDay: float, guestsPerDay: float}>
     */
    public static function columns(?int $now = null): array
    {
        $sums = Cache::remember('media-totals', self::TOTALS_TTL, self::totals(...));
        $days = intdiv(($now ?? time()) - (new DateTimeImmutable(self::FIRST_LOGIN))->getTimestamp(), 86400);
        $columns = [];
        foreach ($sums as $column => $s) {
            $columns[] = [
                'label' => $column === 0 ? 'Total' : "Server $column",
                'chats' => $s['chats'],
                'logins' => $s['logins'],
                'regs' => $s['regs'],
                'guests' => $s['guests'],
                'regsPct' => round(self::ratio($s['regs'], $s['logins']) * 100, 1),
                'guestsPct' => round(self::ratio($s['guests'], $s['logins']) * 100, 1),
                'perChat' => round(self::ratio($s['chatRegs'] + $s['chatGuests'], $s['chats'])),
                'regsPerChat' => round(self::ratio($s['chatRegs'], $s['chats'])),
                'guestsPerChat' => round(self::ratio($s['chatGuests'], $s['chats'])),
                'perDay' => round(self::ratio($s['logins'], $days)),
                'regsPerDay' => round(self::ratio($s['regs'], $days)),
                'guestsPerDay' => round(self::ratio($s['guests'], $days)),
            ];
        }
        return $columns;
    }

    /**
     * Valid logins and accounts per server, index 0 is the sum. The logins query reads only the index
     * idx_logins_server (migrations/2026-11-23-counts-from-logins.sql).
     *
     * @return array<int, array{chats: int, logins: int, regs: int, guests: int, chatRegs: int, chatGuests: int}>
     */
    private static function totals(): array
    {
        $sums = array_fill_keys([0, ...self::SERVERS], ['chats' => 0, 'logins' => 0, 'regs' => 0, 'guests' => 0, 'chatRegs' => 0, 'chatGuests' => 0]);
        $add = function (int $server, string $field, int $value) use (&$sums): void {
            if (isset($sums[$server])) {
                $sums[$server][$field] += $value;
                $sums[0][$field] += $value;
            }
        };
        $logins = Database::query("SELECT `l_server`, `l_gast`, COUNT(*) AS total, SUM(`l_u_id` <> 0) AS of_accounts
            FROM `logins` WHERE `l_valid` = 1 GROUP BY `l_server`, `l_gast`");
        while ($row = Database::fetch($logins)) {
            $server = (int)$row['l_server'];
            $guest = (int)$row['l_gast'] === 1;
            $add($server, 'logins', (int)$row['total']);
            $add($server, $guest ? 'guests' : 'regs', (int)$row['total']);
            $add($server, $guest ? 'chatGuests' : 'chatRegs', (int)$row['of_accounts']);
        }
        $accounts = Database::query("SELECT `u_server`, COUNT(*) AS chats FROM `userData` GROUP BY `u_server`");
        while ($row = Database::fetch($accounts)) {
            $add((int)$row['u_server'], 'chats', (int)$row['chats']);
        }
        return $sums;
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
        $perDay = self::loginsPerDay($previous->getTimestamp(), $now->getTimestamp());
        return [
            'labels' => range(1, 31),
            'prev' => ['label' => Format::monthName($previous), 'data' => self::month($perDay, $previous, (int)$previous->format('t'))],
            'cur' => ['label' => Format::monthName($current), 'data' => self::month($perDay, $current, (int)$now->format('j'))],
        ];
    }

    /**
     * Valid logins per day (German time, "Y-m-d") between two times. Counted per hour in the database and
     * added up per day here: German time differs from UTC by whole hours, so every hour belongs to exactly one
     * German day, also on the days daylight saving time starts or ends. Reads only the index
     * idx_logins_timestamp_valid_user.
     *
     * @return array<string, int>
     */
    private static function loginsPerDay(int $from, int $to): array
    {
        $rows = Database::query(
            "SELECT UNIX_TIMESTAMP(`l_timestamp`) DIV 3600 AS hour, COUNT(*) AS logins FROM `logins`
             WHERE `l_timestamp` >= FROM_UNIXTIME(?) AND `l_timestamp` < FROM_UNIXTIME(?) AND `l_valid` = 1 GROUP BY hour",
            [$from, $to + 1],
        );
        $days = [];
        while ($row = Database::fetch($rows)) {
            $day = date('Y-m-d', (int)$row['hour'] * 3600);
            $days[$day] = ($days[$day] ?? 0) + (int)$row['logins'];
        }
        return $days;
    }

    /**
     * @param array<string, int> $perDay
     * @return list<?int> 31 values: logins on day 1–$lastDay of $month, null after that
     */
    private static function month(array $perDay, DateTimeImmutable $month, int $lastDay): array
    {
        $values = [];
        for ($d = 1; $d <= 31; $d++) {
            $values[] = $d <= $lastDay ? ($perDay[$month->format('Y-m-') . sprintf('%02d', $d)] ?? 0) : null;
        }
        return $values;
    }

    /**
     * Roughly how many chats have registered since 2009, rounded down to tens (for "über N"). The highest
     * account ID: IDs are never reused, so it counts deleted chats too. Not exact (an ID can be skipped,
     * the newest accounts may be deleted), hence rounded and shown separately from the table.
     */
    public static function registeredEver(): int
    {
        $max = (int)Database::fetch(Database::query("SELECT MAX(`u_id`) AS max_id FROM `userData`"))['max_id'];
        return $max >= 10 ? intdiv($max, 10) * 10 : $max;
    }

    /** $a / $b, or 0 when $b is 0 (a server without chats or logins). */
    private static function ratio(int $a, int $b): float
    {
        return $b ? $a / $b : 0.0;
    }
}
