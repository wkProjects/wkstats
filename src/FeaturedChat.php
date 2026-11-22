<?php

namespace WkStats;

/** "Chat der Woche" box on the start page (chosen by cron/chatderwoche.php into table cotd). */
final class FeaturedChat
{
    /** HTML for the box, or "" if there is no featured chat (yet) or it was deleted. */
    public static function render(): string
    {
        $cotd = self::current();
        if (!$cotd) {
            return "";
        }
        $chat = Database::fetch(Database::query("SELECT `u_server`,`u_chat`,`u_page`,`u_title` FROM `userData` WHERE `u_id`=?", [$cotd['c_u_id']]));
        if (!$chat) {
            return "";
        }
        $counts = Embed::counts((int)$cotd['c_u_id']);

        $url = Toplist::chatUrl($chat['u_server'], $chat['u_chat'], $chat['u_page']);
        $label = ($chat['u_title'] != "") ? e($chat['u_title']) : $url;
        $cstring = e("server" . $chat['u_server'] . "/" . $chat['u_chat']);
        $link = "<div style=\"width: 468px; margin: auto;\"><div class='no_banner'><span class='top_no_banner'><a href='$url' target='_blank'>" . $cstring . "</a></span><br /></div><a href='$url' target='_blank'>$label</a></div>";
        $count = self::online((int)$chat['u_server'], $chat['u_chat']);
        $online = $count === null ? "" : "<tr><td>Momentan online:</td><td>" . $count . " User</td></tr>";

        // No owner nickname: it isn't needed to present the chat (data minimisation, see Datenschutz page)
        return "<br />" . $link . "<br /><div align='center'><table><tr><td>Logins bisher:</td><td>" . $counts['total'] . "</td></tr>"
            . "<tr><td>Logins heute:</td><td>" . $counts['today'] . "</td></tr>"
            . $online . "</table></div>";
    }

    /** Seconds the online count (or a failed request) is cached. */
    public const ONLINE_TTL = 300;

    /**
     * How many users are in the chat right now, asked from Webkicks, or null if Webkicks doesn't answer.
     * Cached in APCu, failures included, so the start page waits for Webkicks at most once per ONLINE_TTL.
     */
    private static function online(int $server, string $chat): ?int
    {
        return Cache::remember("featured-online:$server:$chat", self::ONLINE_TTL, function () use ($server, $chat): ?int {
            $context = stream_context_create(['http' => ['timeout' => 2]]);
            $text = @file_get_contents("https://server$server.webkicks.de/" . rawurlencode($chat) . "/active/text", false, $context);
            // Unknown chats answer with status 200 and a text ("Ungültiger Chatname"), not with a number
            return $text !== false && ctype_digit(trim($text)) ? (int)trim($text) : null;
        });
    }

    /** @return array{c_u_id: string}|false */
    private static function current(): array|false
    {
        return Database::fetch(Database::query("SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1"));
    }
}
