<?php

declare(strict_types=1);

namespace WkStats;

use DateInterval;
use DateTimeInterface;
use IntlDateFormatter;

/** Small display helpers that return HTML or text. */
final class Format
{
    /**
     * "3. März 2026": date with the German month name, in the site's time zone (ICU via ext-intl;
     * date('F') would give English names). Twig filter: {{ time|date_de }}
     */
    public static function longDate(int $time): string
    {
        return self::german('d. MMMM y')->format($time) ?: throw new \RuntimeException("Can't format time $time");
    }

    /** German name of the month of $date ("März"). */
    public static function monthName(DateTimeInterface $date): string
    {
        return self::german('LLLL')->format($date) ?: throw new \RuntimeException("Can't format month");
    }

    /** @var array<string, IntlDateFormatter> */
    private static array $formatters = [];

    /** Formatter for an ICU pattern, German, in PHP's current time zone. */
    private static function german(string $pattern): IntlDateFormatter
    {
        $zone = date_default_timezone_get();
        return self::$formatters["$zone|$pattern"] ??= new IntlDateFormatter(
            'de_DE', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $zone, IntlDateFormatter::GREGORIAN, $pattern
        );
    }

    /** Duration after "seit": "15 Jahren, 5 Monaten und 2 Tagen", "1 Jahr und 1 Tag"; zero parts are left out. */
    public static function existTime(DateInterval $interval): string
    {
        $parts = [];
        foreach ([[$interval->y, 'Jahr', 'Jahren'], [$interval->m, 'Monat', 'Monaten'], [$interval->d, 'Tag', 'Tagen']] as [$n, $one, $many]) {
            if ($n) {
                $parts[] = $n . ' ' . ($n === 1 ? $one : $many);
            }
        }
        $last = array_pop($parts);
        return $parts ? implode(', ', $parts) . ' und ' . $last : (string)$last;
    }

    /** Text smileys (":-)", ";)", ":D" …, with or without nose, any case) and the emoji that replaces them. */
    private const SMILEYS = [':)' => '🙂', ':(' => '🙁', ':d' => '😄', ':p' => '😛', ';)' => '😉'];

    /** Replace text smileys with emojis. One pass, so an inserted emoji is never matched again. */
    public static function smilies(string $text): string
    {
        return (string)preg_replace_callback('/([:;])-?([)(dp])/i', function (array $m): string {
            return self::SMILEYS[$m[1] . strtolower($m[2])] ?? $m[0];
        }, $text);
    }
}
