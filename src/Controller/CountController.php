<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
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

    public function count(): Response
    {
        // Own session for counting (separate from the login session). Together with the nickname check,
        // it stops the same browser from being counted again within 30 minutes. It can't stop other browsers.
        session_name('wkcount');
        session_set_cookie_params(['lifetime' => Counter::DELAY, 'secure' => true, 'samesite' => 'None']);
        session_start();

        $fetchDest = $this->request->headers->get('Sec-Fetch-Dest') ?? '';
        $headers = ['Access-Control-Allow-Origin' => '*', 'Content-Type' => match ($fetchDest) {
            'iframe' => 'text/html',
            'script' => 'text/javascript',
            default => 'text/html; charset=UTF-8',
        }];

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
        $valid = (new Counter($this->app->db))->record($login['server'], $login['chat'], $login['guest'], $user, $_SESSION[$sessionKey] ?? null);
        if ($valid === true) {
            $_SESSION[$sessionKey] = now()->getTimestamp();
        }
        $body = '/*'
            . 'Login: ' . $user . ' in server' . $login['server'] . '/' . $login['chat'] . PHP_EOL
            . 'Status: ' . ($valid ? 'Gültig' : 'Ungültig') . PHP_EOL
            . '*/';
        return new Response($body, 200, $headers);
    }
}
