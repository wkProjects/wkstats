<?php

declare(strict_types=1);

namespace WkStats\Controller;

use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Response;
use WkStats\ChatStats;
use WkStats\Clock;

use function Symfony\Component\Clock\now;

/**
 * /statistik (overall and today) and /statistik/detail (chosen time range) of the logged-in chat. Members only.
 * Rendered on the server; the forms are GET forms, so every view has its own URL and can be reloaded.
 */
final class StatsController extends Controller
{
    /** Choices for the length of the toplist */
    private const TOPLIST_SIZES = [5, 10, 15, 20, 25, 30, 35, 40, 45, 50];
    private const TOPLIST_DEFAULT = 10;
    /** Value format of <input type="datetime-local"> */
    private const INPUT_FORMAT = 'Y-m-d\TH:i';

    public function overview(): Response
    {
        $chat = $this->app->memberChat();
        $stats = $this->app->chatStats;
        $size = $this->toplistSize();
        $since = $chat['since'];
        $counts = $stats->summary($chat['id']);
        $columns = [
            'total' => ['label' => 'Insgesamt', 'counts' => $counts['total'],
                'top' => self::withPercent($stats->topUsers($chat['id'], $size, $since), $counts['total']['all'])],
            'today' => ['label' => 'Heute', 'counts' => $counts['today'],
                'top' => self::withPercent($stats->topUsers($chat['id'], $size, max($since, Clock::todayStart())), $counts['today']['all'])],
        ];

        return $this->page('members/stats.html.twig', [
            'columns' => $columns,
            'sizes' => self::TOPLIST_SIZES,
            'size' => $size,
        ]);
    }

    public function detail(): Response
    {
        $chat = $this->app->memberChat();
        $stats = $this->app->chatStats;
        $size = $this->toplistSize();
        $now = now();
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
            ($this->request->query->has('von') && $this->time('von') === null) || ($this->request->query->has('bis') && $this->time('bis') === null) => 'Bitte gib Start- und Endzeit vollständig an.',
            $from > $to => 'Die Startzeit liegt nach der Endzeit.',
            default => null,
        };
        if ($error !== null) {
            return $this->page('members/stats_detail.html.twig', ['error' => $error] + $vars, 422);
        }

        // The end minute counts completely (bis=12:30 includes 12:30:59); logins from before a reset don't count
        $start = max($from->getTimestamp(), $chat['since']);
        $end = $to->getTimestamp() + 60;
        $counts = $stats->counts($chat['id'], $start, $end);
        return $this->page('members/stats_detail.html.twig', [
            'counts' => $counts,
            'top' => self::withPercent($stats->topUsers($chat['id'], $size, $start, $end), $counts['all']),
        ] + $vars);
    }

    private function toplistSize(): int
    {
        $size = filter_var($this->query('anzahl'), FILTER_VALIDATE_INT);
        return in_array($size, self::TOPLIST_SIZES, true) ? $size : self::TOPLIST_DEFAULT;
    }

    /** Time from a datetime-local field of the query string (site time zone), or null if missing/invalid. */
    private function time(string $key): ?DateTimeImmutable
    {
        $value = $this->query($key);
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
