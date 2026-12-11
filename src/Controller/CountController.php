<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use WkStats\ChatStats;
use WkStats\Counter;
use WkStats\Webkicks;

use function Symfony\Component\Clock\now;

/**
 * /__count.php: the counting script in the chats' announcements (see /codes). The URL stays as it is, the
 * chats have it. Called as a script from the chat, it stores the login; called without a chat address
 * (e.g. the browser sent no full referrer), it answers with a small script or frame (resources/count/)
 * that calls it again with the address as ?referrer=.
 */
final class CountController extends Controller
{
    private const ASSETS = __DIR__ . '/../../resources/count/';

    /**
     * The counting session "wkcount", separate from the login session (Session, never used in the same request):
     * it lives for Counter::DELAY and is sent with the chat's requests from webkicks.de, so SameSite=None.
     */
    private const SESSION_OPTIONS = [
        'name' => 'wkcount',
        'cookie_lifetime' => Counter::DELAY,
        'cookie_path' => '/',
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'none',
        // no caching headers from the session; web/index.php marks the response instead
        'cache_limiter' => '0',
    ];

    public function count(): Response
    {
        // Own session for counting (separate from the login session). Together with the nickname check,
        // it stops the same browser from being counted again within 30 minutes. It can't stop other browsers.
        $session = new Session(new NativeSessionStorage(self::SESSION_OPTIONS));
        $session->start();

        $fetchDest = $this->request->headers->get('Sec-Fetch-Dest') ?? '';
        $headers = [
            'Access-Control-Allow-Origin' => '*',
            // Only the counting endpoint may be framed by Webkicks chats; all other pages use frame-ancestors 'none'
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src * data:; object-src 'none'; frame-ancestors https://*.webkicks.de; form-action 'self'; base-uri 'self'; manifest-src 'self'",
            'Content-Type' => match ($fetchDest) {
                'iframe' => 'text/html',
                'script' => 'text/javascript',
                default => 'text/html; charset=UTF-8',
            },
        ];

        $referrer = $this->request->headers->get('Referer') ?? '';
        // Only the chat server's root (referrer policy cut it off): use the address the helper script sent
        if (preg_match('%https?://server' . Webkicks::serverPattern() . '\.webkicks\.de/$%', $referrer) === 1) {
            $referrer = (string)base64_decode($this->query('referrer') ?? '');
        }
        $login = Counter::parse($referrer);
        if ($login === null || !$this->app->counting) {
            $file = match ($fetchDest) {
                'iframe' => 'countscript.html',
                'script' => 'countscript.js',
                default => null,
            };
            return new Response($file === null ? '' : (string)file_get_contents(self::ASSETS . $file), 200, $headers);
        }

        $user = ($this->request->headers->get('DNT') === '1' || $this->request->headers->get('Sec-GPC') === '1') ? ChatStats::ANONYMOUS : $login['user'];
        $sessionKey = 'c_' . $login['server'] . '_' . strtolower($login['chat']);
        $valid = (new Counter($this->app->db))->record($login['server'], $login['chat'], $login['guest'], $user, self::lastCounted($session->get($sessionKey)));
        if ($valid === true) {
            $session->set($sessionKey, now()->getTimestamp());
        }
        $body = '/*'
            . 'Login: ' . $user . ' in server' . $login['server'] . '/' . $login['chat'] . PHP_EOL
            . 'Status: ' . ($valid ? 'Gültig' : 'Ungültig') . PHP_EOL
            . '*/';
        return new Response($body, 200, $headers);
    }

    /** When this browser was last counted for the chat (a timestamp in the counting session), or null. */
    private static function lastCounted(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}
