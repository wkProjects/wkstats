<?php

namespace WkStats;

/**
 * Data for the page frame: navigation, design, warnings and the login box / chat summary in the sidebar.
 * Used by templates/layout.html.twig.
 */
final class Layout
{
    /** Selectable designs; the index is what userData.u_style stores: [html data-theme value (style/site.css), name in the profile form] */
    public const DESIGNS = [['blue', 'Blau'], ['gray', 'Grau'], ['green', 'Grün'], ['orange', 'Orange'], ['pink', 'Pink'], ['red', 'Rot']];

    /**
     * Logged-in chat with its frame settings, or null for visitors. A banned account is logged out
     * and gets the page as a visitor.
     *
     * @return array{id: int, nick: string, server: string, chat: string, since: int, style: int}|null
     */
    public static function user(): ?array
    {
        // Once per request: controllers and the layout both ask
        if (self::$userLoaded) {
            return self::$user;
        }
        self::$userLoaded = true;
        return self::$user = self::loadUser();
    }

    /**
     * The logged-in chat on a members-only route (login: true in web/app.php), where the router has
     * already sent visitors to the "not logged in" page.
     *
     * @return array{id: int, nick: string, server: string, chat: string, since: int, style: int}
     */
    public static function member(): array
    {
        return self::user() ?? throw new \LogicException('Members-only page without login; is the route missing login: true?');
    }

    /** @var array{id: int, nick: string, server: string, chat: string, since: int, style: int}|null */
    private static ?array $user = null;
    private static bool $userLoaded = false;

    /** @return array{id: int, nick: string, server: string, chat: string, since: int, style: int}|null */
    private static function loadUser(): ?array
    {
        $id = Session::userId();
        $row = $id === null ? null : Database::one("SELECT `u_nick`, `u_server`, `u_chat`, `u_time`, `u_style`, `u_banned` FROM `userData` WHERE u_id=?", [$id]);
        if ($row === null) {
            return null;
        }
        if ($row['u_banned'] === 1) {
            Session::end();
            return null;
        }
        return [
            'id' => $id,
            'nick' => $row['u_nick'],
            'server' => (string)$row['u_server'],
            'chat' => $row['u_chat'],
            'since' => $row['u_time'],
            'style' => $row['u_style'],
        ];
    }

    /** Has the chat's counting script reported at least one login? (Otherwise the welcome hint is shown.) */
    public static function hasLogins(int $userId): bool
    {
        return Database::value("SELECT 1 FROM logins WHERE l_u_id=? LIMIT 1", [$userId]) !== null;
    }

    /**
     * Everything layout.html.twig needs.
     *
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $user = self::user();
        return [
            'user' => $user,
            'style' => (self::DESIGNS[$user['style'] ?? 0] ?? self::DESIGNS[0])[0],
            'counting' => ($_ENV['COUNTING'] ?? '') === '1',
            'hasLogins' => $user === null || self::hasLogins($user['id']),
            'stats' => $user === null ? null : ChatStats::summary($user['id']),
        ];
    }
}
