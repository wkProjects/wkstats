<?php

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
        return self::german('d. MMMM y')->format($time);
    }

    /** German name of the month of $date ("März"). */
    public static function monthName(DateTimeInterface $date): string
    {
        return self::german('LLLL')->format($date);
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

    /** Replace text smileys with images. */
    public static function smilies(string $text): string
    {
        $text = preg_replace("/:-?\)/si", "<img src=\"style/images/smileys/happy.png\" alt=\":-)\" />", $text);
        $text = preg_replace("/:-?\(/si", "<img src=\"style/images/smileys/unhappy.png\" alt=\":-(\" />", $text);
        $text = preg_replace("/:-?D/si", "<img src=\"style/images/smileys/lach.png\" alt=\":-D\" />", $text);
        $text = preg_replace("/:-?P/si", "<img src=\"style/images/smileys/zunge.png\" alt=\":-P\" />", $text);
        $text = preg_replace("/;-?\)/si", "<img src=\"style/images/smileys/zwinker.png\" alt=\";-)\" />", $text);
        return $text;
    }
}
