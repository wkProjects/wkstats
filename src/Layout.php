<?php

namespace WkStats;

/**
 * Data for the page frame: navigation, design, warnings and the login box / chat summary in the sidebar.
 * Used by templates/layout.html.twig and, until all pages are migrated, by the old _header/_sidebar includes.
 */
final class Layout
{
    /**
     * Logged-in chat with its frame settings, or null for visitors. A banned account is logged out
     * (redirect, ends the request), as the old header did.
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
        if ($id === null) {
            return null;
        }
        $row = Database::fetch(Database::query("SELECT `u_time`, `u_style`, `u_banned` FROM `userData` WHERE u_id=?", [$id]));
        if ($row === false) {
            return null;
        }
        if ((int)$row['u_banned'] === 1) {
            Url::redirect(URL . "logout");
        }
        return [
            'id' => $id,
            'nick' => (string)$_SESSION['u_nick'],
            'server' => (string)$_SESSION['u_server'],
            'chat' => (string)$_SESSION['u_chat'],
            'since' => (int)$row['u_time'],
            'style' => (int)$row['u_style'],
        ];
    }

    /** Has the chat's counting script reported at least one login? (Otherwise the welcome hint is shown.) */
    public static function hasLogins(int $userId): bool
    {
        return Database::fetch(Database::query("SELECT 1 FROM logins WHERE l_u_id=? LIMIT 1", [$userId])) !== false;
    }

    /**
     * Login counts for the sidebar.
     *
     * @return array{total: array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float},
     *               today: array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float},
     *               perDay: float}
     */
    public static function stats(int $userId): array
    {
        $today = Database::query("SELECT count(1) as total, l_gast FROM `logins` WHERE l_valid = 1 AND l_u_id = ? AND l_timestamp >= FROM_UNIXTIME(?) AND l_timestamp < FROM_UNIXTIME(?) GROUP BY l_gast", [$userId, Clock::todayStart(), Clock::tomorrowStart()]);
        $total = Database::query("SELECT count(1) as total, l_gast FROM `logins` WHERE l_valid = 1 AND l_u_id = ? GROUP BY l_gast", [$userId]);
        $recent = Database::fetch(Database::query("SELECT count(1) as anzahl FROM logins WHERE l_valid=1 AND l_u_id=? AND l_timestamp > NOW() - INTERVAL " . Toplist::DAYS . " Day", [$userId]));
        return [
            'total' => self::split($total->fetchAll()),
            'today' => self::split($today->fetchAll()),
            'perDay' => round((int)$recent['anzahl'] / Toplist::DAYS, 2),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows count per l_gast
     * @return array{all: int, regs: int, guests: int, regsPct: float, guestsPct: float}
     */
    private static function split(array $rows): array
    {
        $regs = $guests = 0;
        foreach ($rows as $row) {
            if ($row['l_gast']) {
                $guests = (int)$row['total'];
            } else {
                $regs = (int)$row['total'];
            }
        }
        $all = $regs + $guests;
        return [
            'all' => $all,
            'regs' => $regs,
            'guests' => $guests,
            'regsPct' => $all ? round($regs / $all * 100, 1) : 0.0,
            'guestsPct' => $all ? round($guests / $all * 100, 1) : 0.0,
        ];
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
            'style' => Style::SHEETS[$user['style'] ?? 0] ?? 'blue',
            'counting' => ($_ENV['COUNTING'] ?? '') === '1',
            'hasLogins' => $user === null || self::hasLogins($user['id']),
            'stats' => $user === null ? null : self::stats($user['id']),
        ];
    }
}
