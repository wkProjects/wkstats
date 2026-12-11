<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Database;

/**
 * News on the start page (logged-in users only). They are written by the operator directly in the
 * database (there is no admin interface), so title and text are trusted HTML.
 */
final readonly class News
{
    public function __construct(private Database $db)
    {
    }

    /**
     * The newest $limit news, newest first. title and content are HTML (content formatted with format()).
     *
     * @return list<array{id: int, title: string, content: string, time: int, author: ?string}>
     */
    public function latest(int $limit): array
    {
        $rows = $this->db->all(
            "SELECT n.`n_id`, n.`n_title`, n.`n_content`, n.`n_time`, u.`u_nick`
             FROM `news` n LEFT JOIN `userData` u ON u.`u_id` = n.`n_author`
             ORDER BY n.`n_id` DESC LIMIT " . max(1, $limit)
        );
        return array_map(fn (array $row): array => [
            'id' => $row['n_id'],
            'title' => $row['n_title'],
            'content' => self::format($row['n_content']),
            'time' => $row['n_time'],
            'author' => $row['u_nick'],   // null if the author's account is gone
        ], $rows);
    }

    /** Remember that the user has seen all news up to $newestId (for the "Neue News" notice at the next login). */
    public function markRead(int $userId, int $newestId): void
    {
        $this->db->query("UPDATE `userData` SET `u_lastnews`=? WHERE `u_id`=?", [$newestId, $userId]);
    }

    /** Line breaks, smileys (as emojis) and [url=...]/[burl=...] links (new window) in trusted HTML. */
    public static function format(string $content): string
    {
        $content = Format::smilies(nl2br($content));
        $content = (string)preg_replace("/\[url=(.+)\](.+)\[\/url\]/i", "<a href=\"$1\" title=\"$2\">$2</a>", $content);
        return (string)preg_replace("/\[burl=(.+)\](.+)\[\/burl\]/i", "<a href=\"$1\" target=\"_blank\" title=\"$2\">$2</a>", $content);
    }
}
