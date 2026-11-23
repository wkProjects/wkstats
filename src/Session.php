<?php

namespace WkStats;

/** Login session handling. */
final class Session
{
    /**
     * Start the session with the same cookie settings everywhere. Different settings in different
     * places create two PHPSESSID cookies (with and without Domain), and PHP then reads the wrong one.
     * With $onlyIfCookie, no session (and no cookie) is created for visitors who don't have one yet.
     * SameSite=Lax: browsers don't send the cookie with POST requests from other sites, so another site
     * can't submit the forms (login box, /ucp, logout) as the logged-in chat. Without the attribute, Safari
     * and Firefox send it.
     */
    public static function start(bool $onlyIfCookie = true): void
    {
        if (session_status() !== PHP_SESSION_NONE || ($onlyIfCookie && !isset($_COOKIE[session_name()]))) {
            return;
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',      // host-only cookie
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /**
     * Delete the session cookie the old login code set with Domain=<SERVER_NAME>.
     * Browsers keep it next to the host-only cookie and may send it first.
     */
    public static function deleteLegacyCookie(): void
    {
        if (!empty($_SERVER['SERVER_NAME'])) {
            setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'domain' => $_SERVER['SERVER_NAME'], 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    /** ID of the logged-in chat (whose statistics the request may read), or null if not logged in. */
    public static function userId(): ?int
    {
        self::start();
        return empty($_SESSION['u_id']) ? null : (int)$_SESSION['u_id'];
    }

    /**
     * Log out: empty and destroy the session and remove its cookie(s), so the browser doesn't keep sending a dead ID.
     * Does nothing if the request brought no session cookie, e.g. a POST from another site (SameSite=Lax):
     * deleting the cookie anyway would let any site log visitors out.
     */
    public static function end(): void
    {
        self::start();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        session_destroy();
        setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
        self::deleteLegacyCookie();
    }
}
