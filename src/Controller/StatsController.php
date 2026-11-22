<?php

namespace WkStats\Controller;

use DateTimeImmutable;
use WkStats\ChatStats;
use WkStats\Clock;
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

    public static function overview(): Response
    {
        $user = Layout::member();
        $size = self::toplistSize();
        $since = $user['since'];
        $counts = ChatStats::summary($user['id']);
        $columns = [
            'total' => ['label' => 'Insgesamt', 'counts' => $counts['total'],
                'top' => self::withPercent(ChatStats::topUsers($user['id'], $size, $since), $counts['total']['all'])],
            'today' => ['label' => 'Heute', 'counts' => $counts['today'],
                'top' => self::withPercent(ChatStats::topUsers($user['id'], $size, max($since, Clock::todayStart())), $counts['today']['all'])],
        ];

        return View::page('members/stats.html.twig', [
            'columns' => $columns,
            'sizes' => self::TOPLIST_SIZES,
            'size' => $size,
        ]);
    }

    public static function detail(): Response
    {
        $user = Layout::member();
        $size = self::toplistSize();
        $now = new DateTimeImmutable();
        $from = self::time('von') ?? $now->modify('first day of this month midnight');
        $to = self::time('bis') ?? $now;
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
            (isset($_GET['von']) && self::time('von') === null) || (isset($_GET['bis']) && self::time('bis') === null) => 'Bitte gib Start- und Endzeit vollständig an.',
            $from > $to => 'Die Startzeit liegt nach der Endzeit.',
            default => null,
        };
        if ($error !== null) {
            return View::page('members/stats_detail.html.twig', ['error' => $error] + $vars, 422);
        }

        // The end minute counts completely (bis=12:30 includes 12:30:59); logins from before a reset don't count
        $start = max($from->getTimestamp(), $user['since']);
        $end = $to->getTimestamp() + 60;
        $counts = ChatStats::counts($user['id'], $start, $end);
        return View::page('members/stats_detail.html.twig', [
            'counts' => $counts,
            'top' => self::withPercent(ChatStats::topUsers($user['id'], $size, $start, $end), $counts['all']),
        ] + $vars);
    }

    private static function toplistSize(): int
    {
        $size = filter_var($_GET['anzahl'] ?? null, FILTER_VALIDATE_INT);
        return in_array($size, self::TOPLIST_SIZES, true) ? $size : self::TOPLIST_DEFAULT;
    }

    /** Time from a datetime-local field of the query string (site time zone), or null if missing/invalid. */
    private static function time(string $key): ?DateTimeImmutable
    {
        $value = $_GET[$key] ?? null;
        if (!is_string($value)) {
            return null;
        }
        $time = DateTimeImmutable::createFromFormat('!' . self::INPUT_FORMAT, $value);
        // createFromFormat rolls over impossible dates (31.02.) instead of failing; the round trip catches that
        return $time !== false && $time->format(self::INPUT_FORMAT) === $value ? $time : null;
    }

    /**
     * @param list<array{place: int, nick: string, logins: int}> $top
     * @return list<array{place: int, nick: string, logins: int, percent: float}> share of all logins in the range
     */
    private static function withPercent(array $top, int $all): array
    {
        return array_map(fn (array $row): array => $row + ['percent' => ChatStats::percent($row['logins'], $all)], $top);
    }
}
