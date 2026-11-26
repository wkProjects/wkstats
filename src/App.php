<?php

declare(strict_types=1);

namespace WkStats;

use Symfony\Component\Mime\Address;

/**
 * The services of a request, created once by bootstrap.php and handed to the controllers and commands.
 * Creating them is cheap: the database connects on the first query.
 */
final class App
{
    private ?View $view = null;
    /** @var array{id: int, nick: string, server: string, chat: string, since: int, style: int}|false|null false: not loaded yet */
    private array|false|null $user = false;

    public function __construct(
        public readonly Database $db,
        public readonly Mail $mail,
        /** Public address without trailing slash (Url::site()), '' if not configured */
        public readonly string $siteUrl,
        /** COUNTING=1: the counting script stores logins (off on test systems that must not count) */
        public readonly bool $counting,
        public readonly Accounts $accounts,
        public readonly ChatStats $chatStats,
        public readonly Embed $embed,
    ) {
    }

    /**
     * @param array<string, mixed> $env    $_ENV and the real environment
     * @param array<string, mixed> $server $_SERVER
     */
    public static function fromEnvironment(array $env, array $server): self
    {
        $db = Database::fromEnv($env);
        $siteUrl = Url::site($env, $server);
        if ($siteUrl === null) {
            error_log("Neither COOLIFY_URL nor DDEV_PRIMARY_URL is set; absolute links (e.g. embed codes, reset mails) will be wrong");
        }
        $chatStats = new ChatStats($db);
        return new self(
            $db,
            Mail::fromEnv($env, new Address('system@wkstats.de', 'wkStats')),
            $siteUrl ?? '',
            ($env['COUNTING'] ?? '') === '1',
            new Accounts($db),
            $chatStats,
            new Embed($db, $chatStats),
        );
    }

    public function view(): View
    {
        return $this->view ??= new View(dirname(__DIR__) . '/templates', new Layout($this), $this->siteUrl);
    }

    /**
     * The logged-in chat with its frame settings, or null for visitors. Read from the database once per
     * request; a banned account, or a session whose account no longer exists, is logged out.
     *
     * @return array{id: int, nick: string, server: string, chat: string, since: int, style: int}|null
     */
    public function user(): ?array
    {
        if ($this->user !== false) {
            return $this->user;
        }
        $id = Session::userId();
        $row = $id === null ? null : $this->db->one('SELECT `u_nick`, `u_server`, `u_chat`, `u_time`, `u_style`, `u_banned` FROM `userData` WHERE `u_id` = ?', [$id]);
        if ($id !== null && ($row === null || (int) $row['u_banned'] === 1)) {
            Session::logout();
            $row = null;
        }
        return $this->user = $id === null || $row === null ? null : [
            'id' => $id,
            'nick' => (string) $row['u_nick'],
            'server' => (string) $row['u_server'],
            'chat' => (string) $row['u_chat'],
            'since' => (int) $row['u_time'],
            'style' => (int) $row['u_style'],
        ];
    }

    /**
     * The logged-in chat on a route with login: true, where the guard (web/index.php) has already turned
     * visitors away.
     *
     * @return array{id: int, nick: string, server: string, chat: string, since: int, style: int}
     */
    public function member(): array
    {
        return $this->user() ?? throw new \LogicException('Page for logged-in users without login; is the route missing login: true?');
    }
}
