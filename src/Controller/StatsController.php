<?php

namespace WkStats\Controller;

use DateTimeImmutable;
use WkStats\ChatStats;
use WkStats\Clock;
use WkStats\Database;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\View;

/**
 * /statistik (overall and today) and /statistik/detail (chosen time range) of the logged-in chat. Members only.
 * Rendered on the server; the forms are GET forms, so every view has its own URL and can be reloaded.
 */
final class StatsController
{
    /** Choices for the length of the toplist */
    private const TOPLIST_SIZES = [5, 10, 15, 20, 25, 30, 35, 40, 45, 50];
    private const TOPLIST_DEFAULT = 10;
    /** Value format of <input type="datetime-local"> */
    private const INPUT_FORMAT = 'Y-m-d\TH:i';

    public function overview(): Response
    {
        $user = Layout::member();
        $size = $this->toplistSize();
        $since = $this->countingSince($user['id']);
        $today = Clock::todayStart();
        $columns = [
            'total' => ['label' => 'Insgesamt', 'counts' => ChatStats::counts($user['id'])],
            'today' => ['label' => 'Heute', 'counts' => ChatStats::counts($user['id'], $today, Clock::tomorrowStart())],
        ];
        $columns['total']['top'] = $this->withPercent(ChatStats::topUsers($user['id'], $size, $since), $columns['total']['counts']['all']);
        $columns['today']['top'] = $this->withPercent(ChatStats::topUsers($user['id'], $size, max($since, $today)), $columns['today']['counts']['all']);

        return View::page('members/stats.html.twig', [
            'columns' => $columns,
            'sizes' => self::TOPLIST_SIZES,
            'size' => $size,
        ]);
    }

    public function detail(): Response
    {
        $user = Layout::member();
        $size = $this->toplistSize();
        $now = new DateTimeImmutable();
        $from = $this->time('von') ?? $now->modify('first day of this month midnight');
        $to = $this->time('bis') ?? $now;
        $vars = [
            'from' => $from->format(self::INPUT_FORMAT),
            'to' => $to->format(self::INPUT_FORMAT),
            'sizes' => self::TOPLIST_SIZES,
            'size' => $size,
            'error' => null,
            'counts' => null,
            'top' => [],
        ];

        $error = match (true) {
            (isset($_GET['von']) && $this->time('von') === null) || (isset($_GET['bis']) && $this->time('bis') === null) => 'Bitte gib Start- und Endzeit vollständig an.',
            $from > $to => 'Die Startzeit liegt nach der Endzeit.',
            default => null,
        };
        if ($error !== null) {
            return View::page('members/stats_detail.html.twig', ['error' => $error] + $vars, 422);
        }

        // The end minute counts completely (bis=12:30 includes 12:30:59); logins from before a reset don't count
        $start = max($from->getTimestamp(), $this->countingSince($user['id']));
        $end = $to->getTimestamp() + 60;
        $counts = ChatStats::counts($user['id'], $start, $end);
        return View::page('members/stats_detail.html.twig', [
            'counts' => $counts,
            'top' => $this->withPercent(ChatStats::topUsers($user['id'], $size, $start, $end), $counts['all']),
        ] + $vars);
    }

    private function toplistSize(): int
    {
        $size = filter_var($_GET['anzahl'] ?? null, FILTER_VALIDATE_INT);
        return in_array($size, self::TOPLIST_SIZES, true) ? $size : self::TOPLIST_DEFAULT;
    }

    /** Time from a datetime-local field of the query string (site time zone), or null if missing/invalid. */
    private function time(string $key): ?DateTimeImmutable
    {
        $value = $_GET[$key] ?? null;
        if (!is_string($value)) {
            return null;
        }
        $time = DateTimeImmutable::createFromFormat('!' . self::INPUT_FORMAT, $value);
        // createFromFormat rolls over impossible dates (31.02.) instead of failing; the round trip catches that
        return $time !== false && $time->format(self::INPUT_FORMAT) === $value ? $time : null;
    }

    /** Start of counting (registration or last reset of the statistics) */
    private function countingSince(int $userId): int
    {
        $row = Database::fetch(Database::query("SELECT `u_time` FROM `userData` WHERE `u_id` = ?", [$userId]));
        return $row === false ? 0 : (int)$row['u_time'];
    }

    /**
     * @param list<array{place: int, nick: string, logins: int}> $top
     * @return list<array{place: int, nick: string, logins: int, percent: float}> share of all logins in the range
     */
    private function withPercent(array $top, int $all): array
    {
        return array_map(fn (array $row): array => $row + ['percent' => ChatStats::percent($row['logins'], $all)], $top);
    }
}
