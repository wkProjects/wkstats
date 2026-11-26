<?php

declare(strict_types=1);

namespace WkStats;

/** "Chat der Woche" box on the start page (chosen by cron:chatderwoche into table cotd). */
final readonly class FeaturedChat
{
    public function __construct(private Database $db, private Embed $embed)
    {
    }

    /**
     * Data for the box (templates/start/_featured_chat.html.twig), or null if there is no featured chat (yet)
     * or it was deleted. No owner nickname: it isn't needed to present the chat (see Datenschutz page).
     *
     * @return array{url: string, chat: string, title: string, total: int, today: int, online: ?int}|null
     */
    public function current(): ?array
    {
        $id = $this->db->value("SELECT `c_u_id` FROM `cotd` ORDER BY `c_time` DESC LIMIT 1");
        $chat = $id === null ? null : $this->db->one("SELECT `u_server`,`u_chat`,`u_page`,`u_title` FROM `userData` WHERE `u_id`=?", [$id]);
        if ($chat === null) {
            return null;
        }
        $counts = $this->embed->counts($id);
        return [
            'url' => Toplist::chatLink($chat['u_server'], $chat['u_chat'], $chat['u_page']),
            'chat' => "server" . $chat['u_server'] . "/" . $chat['u_chat'],
            'title' => (string)$chat['u_title'],
            'total' => $counts['total']['all'],
            'today' => $counts['today']['all'],
            'online' => self::online($chat['u_server'], $chat['u_chat']),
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
            $text = trim(Webkicks::get(Webkicks::fetchUrl($server, $chat, 'active/text'), 2)['body']);
            // Unknown chats answer with status 200 and a text ("Ungültiger Chatname"), not with a number
            return ctype_digit($text) ? (int)$text : null;
        });
    }
}
