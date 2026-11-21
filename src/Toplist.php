<?php

namespace WkStats;

final class Toplist
{
    /** The toplist and the per-day averages cover this many days. */
    public const DAYS = 90;

    /** Link to a chat: its own login page if set and valid, otherwise the Webkicks page. HTML-escaped. */
    public static function chatUrl($server, $chat, $page = ""): string
    {
        $page = Url::safe($page);
        return e($page !== "" ? $page : "https://server" . (int)$server . ".webkicks.de/" . rawurlencode($chat) . "/");
    }

    /** HTML-escaped. */
    public static function chatTitle($server, $chat, $title = ""): string
    {
        return !empty($title) ? e($title) : e("server$server / $chat");
    }

    /** HTML-escaped. */
    public static function chatName($server, $chat, $name = ""): string
    {
        return !empty($name) ? e($name) : e("server$server / $chat");
    }
}
