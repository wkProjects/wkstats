<?php

namespace WkStats;

use DateInterval;

/** Small display helpers that return HTML or text. */
final class Format
{
    /** Bar showing the share of registered ($reg) and guest ($guest) logins. */
    public static function loginGraph($reg, $guest): string
    {
        if ($reg == 0 && $guest == 0) {
            return "<table style='width:320px;' cellspacing='0'><tr><td style='width:100%;border:1px solid #000;text-align:center;'><small style='font-weight: bold;'>Keine Logins gezählt :(</small></td></tr></table>";
        }
        if ($reg == 0) {
            return "<table style='width:320px;' cellspacing='0'><tr><td class='guest_graph' style='width:100%;'><small style='font-weight: bold;'>100%</small></td></tr></table>";
        }
        if ($guest == 0) {
            return "<table style='width:320px;' cellspacing='0'><tr><td class='reg_graph' style='width:100%;'><small style='font-weight: bold;'>100%</small></td></tr></table>";
        }
        $total = $reg + $guest;
        $a = round(($reg / $total) * 100);
        $b = round(($guest / $total) * 100);
        return "<table style='width:320px;' cellspacing='0'><tr><td class='reg_graph' style='width:" . $a . "%;'><small style='font-weight: bold;'>" . $a . "%</small></td><td class='guest_graph' style='width:" . $b . "%;'><small style='font-weight: bold;'>" . $b . "%</small></td></tr></table>";
    }

    /** "15 Jahren, 5 Monaten und 2 Tagen" */
    public static function existTime(DateInterval $interval): string
    {
        $result = "";
        if ($interval->y) { $result .= $interval->format("%y Jahren"); }
        if ($interval->m) { $result .= $interval->format(", %m Monaten"); }
        if ($interval->d) { $result .= $interval->format(" und %d Tagen "); }
        return $result;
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
