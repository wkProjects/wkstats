<?php

namespace WkStats;

class News
{
    private $id;
    private $title;
    private $content;
    private $author;
    private $date;

    public function getId()
    {
        return $this->id;
    }

    public function setId($id): static
    {
        $this->id = $id;
        return $this;
    }

    /** Raw HTML: news are written by admins directly in the database. */
    public function getTitle()
    {
        return $this->title;
    }

    public function setTitle($title): static
    {
        $this->title = $title;
        return $this;
    }

    /** Raw HTML with line breaks, smileys and [url=...]/[burl=...] links. */
    public function getContent(): string
    {
        return $this->autoLink(Format::smilies(nl2br((string)$this->content)));
    }

    public function setContent($content): static
    {
        $this->content = $content;
        return $this;
    }

    public function getAuthor(): ?string
    {
        return Accounts::nickById($this->author);
    }

    public function setAuthor($author): static
    {
        $this->author = $author;
        return $this;
    }

    public function getDate(): string
    {
        return date("d. F Y \u\m H:i \U\h\r", $this->date);
    }

    public function setDate($date): static
    {
        $this->date = $date;
        return $this;
    }

    /**
     * The newest $limit news. For logged-in users, also marks them as read.
     * @return News[]
     */
    public static function getNews($limit): array
    {
        $result = Database::query("SELECT `n_time`,`n_author`,`n_title`,`n_content`,`n_id` FROM `news` ORDER BY `n_id` DESC LIMIT " . intval($limit));
        $news = [];
        while ($d = Database::fetch($result)) {
            $news[] = (new News())
                ->setTitle($d['n_title'])
                ->setContent($d['n_content'])
                ->setDate($d['n_time'])
                ->setAuthor($d['n_author'])
                ->setId($d['n_id']);
        }

        if (!empty($_SESSION['angemeldet'])) {
            Database::query("UPDATE `userData` SET `u_lastnews`=(SELECT n_id FROM news ORDER BY n_id DESC LIMIT 1) WHERE `u_id`=?", [$_SESSION['u_id']]);
        }
        return $news;
    }

    private function autoLink(string $content): string
    {
        $content = preg_replace("/\[url=(.+)\](.+)\[\/url\]/i", "<a href=\"$1\" title=\"$2\">$2</a>", $content);
        return preg_replace("/\[burl=(.+)\](.+)\[\/burl\]/i", "<a href=\"$1\" target=\"_blank\" title=\"$2\">$2</a>", $content);
    }
}
