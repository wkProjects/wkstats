<?php

declare(strict_types=1);

namespace WkStats;

use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;
use Twig\TwigFilter;
use WkProjects\WebCore\Auth;
use WkProjects\WebCore\Database;
use WkProjects\WebCore\Http\Dispatcher;
use WkProjects\WebCore\Mail;
use WkProjects\WebCore\Migrations;
use WkProjects\WebCore\PasswordReset;
use WkProjects\WebCore\Session;
use WkProjects\WebCore\Url;
use WkProjects\WebCore\Users;
use WkProjects\WebCore\View;

/**
 * The services of a request, created once by bootstrap.php and handed to the controllers and commands.
 * Creating them is cheap: the database connects on the first query.
 *
 * @phpstan-type MemberChat array{id: int, server: int, chat: string, since: int, masterId: int}
 */
final class App
{
    private ?View $view = null;
    private ?Session $session = null;
    private ?RouteCollection $routes = null;
    private ?UrlGenerator $urls = null;
    /** @var array{id: int, nick: string, style: int}|false|null false: not loaded yet */
    private array|false|null $user = false;
    /** @var MemberChat|false|null */
    private array|false|null $chat = false;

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

    public function auth(): Auth
    {
        return new Auth($this->db, sessionColumns: ['last_news']);
    }

    public function users(): Users
    {
        return $this->accounts->users;
    }

    public function migrations(): Migrations
    {
        return new Migrations($this->db, dirname(__DIR__) . '/migrations');
    }

    public function passwordReset(): PasswordReset
    {
        return new PasswordReset($this->db);
    }

    public function view(): View
    {
        return $this->view ??= new View(
            templateDir: dirname(__DIR__) . '/templates',
            layout: (new Layout($this))->data(...),
            siteUrl: $this->siteUrl,
            path: $this->path(...),
            cacheDir: sys_get_temp_dir() . '/wkstats-twig',
            filters: [new TwigFilter('date_de', Format::longDate(...))],
        );
    }

    /** The routes of config/routes.php, loaded once per request. */
    public function routes(): RouteCollection
    {
        return $this->routes ??= Dispatcher::load(dirname(__DIR__) . '/config/routes.php');
    }

    /**
     * Path of a named route, e.g. path('password_form', ['token' => $token]) gives "/passwort/<token>"; in
     * templates {{ path('password_form', {token: token}) }}. Parameters that aren't path variables become the
     * query string. Throws if the route doesn't exist, or a parameter is missing or doesn't match its
     * requirement, so a renamed or removed route can't leave a dead link behind.
     *
     * @param array<string, string|int> $params
     */
    public function path(string $route, array $params = []): string
    {
        return ($this->urls ??= new UrlGenerator($this->routes(), new RequestContext()))->generate($route, $params);
    }

    /** Set by web/index.php for the request; there is none on the command line. */
    public function useSession(Session $session): void
    {
        $this->session = $session;
    }

    /** The login session of this web request. */
    public function session(): Session
    {
        return $this->session ?? throw new \LogicException('No session outside web requests');
    }

    /** @return array{id: int, nick: string, style: int}|null */
    public function user(): ?array
    {
        if ($this->session === null) {
            return null;
        }
        if ($this->user === false) {
            $user = $this->auth()->currentUser($this->session, extraColumns: ['style']);
            $this->user = $user === null ? null : [
                'id' => $user['id'],
                'nick' => $user['nick'],
                'style' => (int)($user['style'] ?? 0),
            ];
        }
        return $this->user;
    }

    /** @return array{id: int, nick: string, style: int} */
    public function member(): array
    {
        return $this->user() ?? throw new \LogicException('Missing login on a member route');
    }

    /** @return list<MemberChat> */
    public function ownChats(int $userId): array
    {
        $rows = $this->db->all(
            'SELECT c.id, c.server, c.chat, c.counting_since, c.master_id
             FROM user_chats uc JOIN chats c ON c.id = uc.chat_id WHERE uc.user_id = ? ORDER BY c.id',
            [$userId],
        );
        return array_map(static fn (array $row): array => [
            'id' => (int)$row['id'],
            'server' => (int)$row['server'],
            'chat' => (string)$row['chat'],
            'since' => (int)$row['counting_since'],
            'masterId' => (int)$row['master_id'],
        ], $rows);
    }

    /**
     * The current UI shows the first managed chat. Never infer ownership from matching IDs.
     * @return MemberChat|null
     */
    public function chat(): ?array
    {
        if ($this->chat === false) {
            $user = $this->user();
            $this->chat = $user === null ? null : ($this->ownChats($user['id'])[0] ?? null);
        }
        return $this->chat;
    }

    /** @return MemberChat */
    public function memberChat(): array
    {
        return $this->chat() ?? throw new \LogicException('Missing chat on a member route');
    }
}
