<?php

namespace WkStats;

/** "Chat der Woche" box on the start page (chosen by cron/chatderwoche.php into table cotd). */
final class FeaturedChat
{
    /**
     * Data for the box (templates/start/_featured_chat.html.twig), or null if there is no featured chat (yet)
     * or it was deleted. No owner nickname: it isn't needed to present the chat (see Datenschutz page).
     *
     * @return array{url: string, chat: string, title: string, total: int, today: int, online: ?int}|null
     */
    public static function current(): ?array
    {
        $cotd = Database::fetch(Database::query("SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1"));
        if (!$cotd) {
            return null;
        }
        $chat = Database::fetch(Database::query("SELECT `u_server`,`u_chat`,`u_page`,`u_title` FROM `userData` WHERE `u_id`=?", [$cotd['c_u_id']]));
        if (!$chat) {
            return null;
        }
        $counts = Embed::counts((int)$cotd['c_u_id']);
        return [
            'url' => Toplist::chatLink($chat['u_server'], $chat['u_chat'], $chat['u_page']),
            'chat' => "server" . $chat['u_server'] . "/" . $chat['u_chat'],
            'title' => (string)$chat['u_title'],
            'total' => $counts['total'],
            'today' => $counts['today'],
            'online' => self::online((int)$chat['u_server'], $chat['u_chat']),
        ];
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
}
