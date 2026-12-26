<?php

declare(strict_types=1);

namespace WkStats;

use DateInterval;
use DateTimeImmutable;
use WkProjects\WebCore\Database;

use function Symfony\Component\Clock\now;

/** Figures for the public Mediadaten page: counts over all chats, per Webkicks server. */
final readonly class MediaStats
{
    /** The first counted login; the start for "exists since" and the per-day averages. */
    private const FIRST_LOGIN = '2009-06-22T14:00:00+0200';

    public function __construct(private Database $db)
    {
    }

    /** How long wkstats has existed. */
    public static function age(): DateInterval
    {
        return (new DateTimeImmutable(self::FIRST_LOGIN))->diff(now());
    }

    /** Seconds the totals are cached: counting all logins takes seconds even from the index */
    public const TOTALS_TTL = 3600;

    /**
     * One column per server, the total first. "chats" are the chats that exist now; the per-chat averages
     * use only their logins (logins of deleted chats are anonymised and belong to no chat any more).
     * Shares in percent (one decimal), averages rounded.
     *
     * @return list<array{label: string, chats: int, logins: int, regs: int, guests: int, regsPct: float, guestsPct: float,
     *                    perChat: float, regsPerChat: float, guestsPerChat: float, perDay: float, regsPerDay: float, guestsPerDay: float}>
     */
    public function columns(): array
    {
        $sums = Cache::remember('media-totals', self::TOTALS_TTL, $this->totals(...));
        $days = intdiv(now()->getTimestamp() - (new DateTimeImmutable(self::FIRST_LOGIN))->getTimestamp(), 86400);
        $columns = [];
        foreach ($sums as $column => $s) {
            $columns[] = [
                'label' => $column === 0 ? 'Total' : "Server $column",
                'chats' => $s['chats'],
                'logins' => $s['logins'],
                'regs' => $s['regs'],
                'guests' => $s['guests'],
                'regsPct' => ChatStats::percent($s['regs'], $s['logins']),
                'guestsPct' => ChatStats::percent($s['guests'], $s['logins']),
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
     * Valid logins and chats per server (Webkicks::SERVERS; other servers are ignored), index 0 is the sum.
     * The logins query reads only the index
     * idx_logins_server (schema.sql).
     *
     * @return array<int, array{chats: int, logins: int, regs: int, guests: int, chatRegs: int, chatGuests: int}>
     */
    private function totals(): array
    {
        $sums = [];
        foreach ([0, ...Webkicks::SERVERS] as $column) {
            $sums[$column] = ['chats' => 0, 'logins' => 0, 'regs' => 0, 'guests' => 0, 'chatRegs' => 0, 'chatGuests' => 0];
        }
        $logins = $this->db->all("SELECT `l_server`, `l_gast`, COUNT(*) AS total, SUM(`l_chat_id` <> 0) AS of_chats
            FROM `logins` WHERE `l_valid` = 1 GROUP BY `l_server`, `l_gast`");
        foreach ($logins as $row) {
            $server = (int)$row['l_server'];
            if ($server === 0 || !isset($sums[$server])) {
                continue;
            }
            $total = (int)$row['total'];
            $ofChats = (int)$row['of_chats'];   // SUM() is a string
            $guest = (int)$row['l_gast'] === 1;   // l_gast is a VARCHAR
            foreach ([$server, 0] as $column) {
                $sums[$column]['logins'] += $total;
                if ($guest) {
                    $sums[$column]['guests'] += $total;
                    $sums[$column]['chatGuests'] += $ofChats;
                } else {
                    $sums[$column]['regs'] += $total;
                    $sums[$column]['chatRegs'] += $ofChats;
                }
            }
        }
        foreach ($this->db->all("SELECT `server`, COUNT(*) AS chats FROM `chats` GROUP BY `server`") as $row) {
            $server = (int)$row['server'];
            if ($server === 0 || !isset($sums[$server])) {
                continue;
            }
            foreach ([$server, 0] as $column) {
                $sums[$column]['chats'] += (int)$row['chats'];
            }
        }
        return $sums;
    }

    /** Months in the chart: the current month and the ones before it. */
    public const CHART_MONTHS = 6;

    /** Latest months enabled by default; older months can be toggled on via the checkboxes. */
    public const CHART_DEFAULT_ACTIVE = 3;

    /**
     * Logins per day in the last CHART_MONTHS months, oldest first and the current month last, for the chart
     * (Chart.js, web/scripts/mediadaten.js). Days after today and after the end of a month are null, so the
     * line stops there.
     *
     * @return array{labels: list<int>, months: list<array{label: string, data: list<?int>, active: bool}>}
     */
    public function chart(): array
    {
        $now = now();
        $current = $now->modify('first day of this month')->setTime(0, 0);
        $first = $current->modify('-' . (self::CHART_MONTHS - 1) . ' months');
        $firstActive = $current->modify('-' . (self::CHART_DEFAULT_ACTIVE - 1) . ' months');
        $perDay = $this->loginsPerDay($first->getTimestamp(), $now->getTimestamp());
        $months = [];
        for ($month = $first; $month <= $current; $month = $month->modify('+1 month')) {
            $lastDay = $month == $current ? (int)$now->format('j') : (int)$month->format('t');
            $months[] = [
                'label' => Format::monthName($month),
                'data' => self::month($perDay, $month, $lastDay),
                'active' => $month >= $firstActive,
            ];
        }
        return ['labels' => range(1, 31), 'months' => $months];
    }

    /** Seconds the monitoring numbers are cached: the URL is public and counts six months of logins */
    public const MONITORING_TTL = 60;

    /**
     * The chart's numbers for the monitoring (Grafana): one entry per day of the last CHART_MONTHS months, today
     * last and incomplete, days without logins as 0. "last24Hours" is what the alert checks: 0 as soon as no
     * login was counted for a full day, without waiting for midnight. Cached for MONITORING_TTL seconds.
     *
     * @return array{last24Hours: int, days: list<array{day: string, logins: int}>} day: its start, ISO 8601
     */
    public function monitoring(): array
    {
        return Cache::remember('media-monitoring', self::MONITORING_TTL, $this->countForMonitoring(...));
    }

    /** @return array{last24Hours: int, days: list<array{day: string, logins: int}>} */
    private function countForMonitoring(): array
    {
        $now = now();
        $first = $now->modify('first day of this month')->setTime(0, 0)->modify('-' . (self::CHART_MONTHS - 1) . ' months');
        $perDay = $this->loginsPerDay($first->getTimestamp(), $now->getTimestamp());
        $days = [];
        for ($day = $first; $day <= $now; $day = $day->modify('+1 day')) {
            $days[] = ['day' => $day->format(DATE_ATOM), 'logins' => $perDay[$day->format('Y-m-d')] ?? 0];
        }
        $last24Hours = (int)$this->db->value(
            "SELECT COUNT(*) FROM `logins` WHERE `l_timestamp` > FROM_UNIXTIME(?) AND `l_valid` = 1",
            [$now->getTimestamp() - 86400],
        );
        return ['last24Hours' => $last24Hours, 'days' => $days];
    }

    /**
     * Valid logins per day (German time, "Y-m-d") between two times. Counted per hour in the database and
     * added up per day here: German time differs from UTC by whole hours, so every hour belongs to exactly one
     * German day, also on the days daylight saving time starts or ends. Reads only the index
     * idx_logins_timestamp_valid_user.
     *
     * @return array<string, int>
     */
    private function loginsPerDay(int $from, int $to): array
    {
        $rows = $this->db->all(
            "SELECT UNIX_TIMESTAMP(`l_timestamp`) DIV 3600 AS hour, COUNT(*) AS logins FROM `logins`
             WHERE `l_timestamp` >= FROM_UNIXTIME(?) AND `l_timestamp` < FROM_UNIXTIME(?) AND `l_valid` = 1 GROUP BY hour",
            [$from, $to + 1],
        );
        $days = [];
        foreach ($rows as $row) {
            $day = date('Y-m-d', $row['hour'] * 3600);
            $days[$day] = ($days[$day] ?? 0) + $row['logins'];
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
     * chat ID: IDs are never reused, so it counts deleted chats too. Not exact (an ID can be skipped,
     * the newest chats may be deleted), hence rounded and shown separately from the table.
     */
    public function registeredEver(): int
    {
        $max = (int)$this->db->value("SELECT MAX(`id`) FROM `chats`");
        return $max >= 10 ? intdiv($max, 10) * 10 : $max;
    }

    /** $a / $b, or 0 when $b is 0 (a server without chats or logins). */
    private static function ratio(int $a, int $b): float
    {
        return $b ? $a / $b : 0.0;
    }
}
