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
use WkProjects\WebCore\View;

/**
 * The services of a request, created once by bootstrap.php and handed to the controllers and commands.
 * Creating them is cheap: the database connects on the first query.
 */
final class App
{
    private ?View $view = null;
    private ?Session $session = null;
    private ?RouteCollection $routes = null;
    private ?UrlGenerator $urls = null;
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

    public function auth(): Auth
    {
        return new Auth(
            $this->db,
            table: 'userData',
            bannedColumn: 'u_banned',
            lastLoginColumn: 'u_last_login',
            sessionColumns: ['u_lastnews', 'u_password_version'],
        );
    }

    public function migrations(): Migrations
    {
        return new Migrations($this->db, dirname(__DIR__) . '/migrations');
    }

    public function passwordReset(): PasswordReset
    {
        return new PasswordReset($this->db, usersTable: 'userData', requestsTable: 'resetRequests');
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
        $id = $this->session?->userId();
        $row = $id === null ? null : $this->db->one('SELECT `u_password_version`, `u_nick`, `u_server`, `u_chat`, `u_time`, `u_style`, `u_banned` FROM `userData` WHERE `u_id` = ?', [$id]);
        // Sessions created before versioning and first logins after registration start at zero.
        if ($id !== null && ($row === null || (int) $row['u_banned'] === 1
            || (int) $row['u_password_version'] !== (int) $this->session->value('u_password_version'))) {
            $this->session->logout();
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
