<?php

declare(strict_types=1);

namespace WkStats;

/**
 * Data for the embeds that chats put on their pages (Controller\\EmbedController).
 * These URLs are requested on every page view of every chat that uses them, so they must be cheap:
 * lookup by an indexed key, one counting query, short cache.
 */
final readonly class Embed
{
    /** Seconds the counts may be old. */
    public const TTL = 60;
    /** Lets browsers and proxies keep a response as long as the counts are cached. */
    public const CACHE_HEADERS = ['Cache-Control' => 'public, max-age=' . self::TTL];

    /** The public key in embed URLs. Must stay MD5(CONCAT_WS('%', nick, server, chat)) — existing embeds use it. */
    public static function key(string $nick, int|string $server, string $chat): string
    {
        return md5($nick . '%' . $server . '%' . $chat);
    }

    public function __construct(private Database $db, private ChatStats $chatStats)
    {
    }

    /** @return array{u_id: int, u_time: int, u_name: string}|null */
    public function account(string $key): ?array
    {
        if (!preg_match('/^[0-9a-f]{32}$/i', $key)) {
            return null;
        }
        $row = $this->db->one("SELECT `u_id`,`u_time`,`u_name` FROM `userData` WHERE `u_embed_key` = ?", [$key]);
        return $row === null ? null : ['u_id' => (int)$row['u_id'], 'u_time' => (int)$row['u_time'], 'u_name' => (string)$row['u_name']];
    }

    public function keyOf(int $userId): ?string
    {
        return $this->db->value("SELECT `u_embed_key` FROM `userData` WHERE `u_id` = ?", [$userId]);
    }

    /**
     * Valid logins of a chat, in total and today (ChatStats::summary()), cached for TTL seconds.
     *
     * @return array{total: array{all: int, regs: int, guests: int}, today: array{all: int, regs: int, guests: int}}
     */
    public function counts(int $userId): array
    {
        return Cache::remember("chat-summary:$userId", self::TTL, fn (): array => $this->chatStats->summary($userId));
    }
}
