<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Database;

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

    /** Generate a key for a new chat. Existing keys remain stored with their chats. */
    public static function key(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function __construct(private Database $db, private ChatStats $chatStats)
    {
    }

    /** @return array{id: int, counting_since: int, name: string}|null */
    public function chat(string $key): ?array
    {
        if (!preg_match('/^[0-9a-f]{32}$/i', $key)) {
            return null;
        }
        $row = $this->db->one("SELECT `id`,`counting_since`,`name` FROM `chats` WHERE `embed_key` = ?", [$key]);
        return $row === null ? null : ['id' => (int)$row['id'], 'counting_since' => (int)$row['counting_since'], 'name' => (string)$row['name']];
    }

    public function keyOf(int $chatId): ?string
    {
        return $this->db->value("SELECT `embed_key` FROM `chats` WHERE `id` = ?", [$chatId]);
    }

    /**
     * Valid logins of a chat, in total and today (ChatStats::summary()), cached for TTL seconds.
     *
     * @return array{total: array{all: int, regs: int, guests: int}, today: array{all: int, regs: int, guests: int}}
     */
    public function counts(int $chatId): array
    {
        return Cache::remember("chat-summary:$chatId", self::TTL, fn (): array => $this->chatStats->summary($chatId));
    }
}
