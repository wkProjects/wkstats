<?php

declare(strict_types=1);

namespace WkStats;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Message\RequestInterface;
use wkprojects\wkapi\Chat;
use wkprojects\wkapi\ChatName;

/**
 * Requests from our server to Webkicks: does a chat exist (registration, cron:cleanup-chats), how many
 * users are online (chat of the week). Links for visitors always point to the real Webkicks; only these
 * server-side requests go to WEBKICKS_FETCH_URL if it is set (the tests point it at a fake, see
 * tests/Support/FakeWebkicks.php), with "{server}" replaced by the server number.
 */
final class Webkicks
{
    /** The Webkicks chat servers */
    public const SERVERS = [1, 2, 3, 4];

    private const DEFAULT_URL = 'https://server{server}.webkicks.de/';

    private static ?ClientInterface $client = null;
    private static ?string $clientFetchUrl = null;

    /** Regex character class for the server number in a chat address, e.g. "[1234]" */
    public static function serverPattern(): string
    {
        return '[' . implode('', self::SERVERS) . ']';
    }

    /**
     * Address of a chat (or a page below it, e.g. "active/text") for a request from our server. The chat in lower
     * case: Webkicks has every chat in lower case only, and answers its address in other case with 404 (see webkicks.md).
     */
    public static function fetchUrl(int $server, string $chat, string $path = ''): string
    {
        $configured = self::configuredFetchUrl();
        $base = $configured !== '' ? $configured : self::DEFAULT_URL;
        return str_replace('{server}', (string)$server, $base) . rawurlencode(strtolower($chat)) . ($path === '' ? '' : "/$path");
    }

    /**
     * What Webkicks says about a chat: 'ok', 'missing' (404, or a redirect away from the chat), 'locked'
     * ("Chat gesperrt.") or 'unknown' (other status, network error, unknown server, invalid chat name).
     *
     * @return 'ok'|'missing'|'locked'|'unknown'
     */
    public static function chatState(int $server, string $chat, float $timeout = 5, ?ClientInterface $client = null): string
    {
        if (!in_array($server, self::SERVERS, true) || !ChatName::isValid($chat)) {
            return 'unknown';
        }
        return Chat::state('server' . $server, $chat, $client ?? self::client(), $timeout)->value;
    }

    /**
     * How many users are in the chat right now (/<chat>/active/text), or null if Webkicks doesn't return a number.
     */
    public static function onlineCount(int $server, string $chat, float $timeout = 2, ?ClientInterface $client = null): ?int
    {
        if (!in_array($server, self::SERVERS, true) || !ChatName::isValid($chat)) {
            return null;
        }
        return Chat::onlineCount('server' . $server, $chat, $client ?? self::client(), $timeout);
    }

    private static function configuredFetchUrl(): string
    {
        // The real environment first: the PHP CLI often has no $_ENV (variables_order without "E"), and the tests
        // must never reach the real Webkicks because of that. $_ENV for a local .env.
        $configured = getenv('WEBKICKS_FETCH_URL') ?: ($_ENV['WEBKICKS_FETCH_URL'] ?? '');
        return is_string($configured) ? $configured : '';
    }

    /**
     * One Guzzle client per process (so cron:cleanup-chats reuses connections); rebuilt if WEBKICKS_FETCH_URL changes.
     */
    private static function client(): ClientInterface
    {
        $fetchUrl = self::configuredFetchUrl();
        if (self::$client !== null && self::$clientFetchUrl === $fetchUrl) {
            return self::$client;
        }
        $stack = HandlerStack::create();
        if ($fetchUrl !== '') {
            $stack->push(static function (callable $handler) use ($fetchUrl): callable {
                return static function (RequestInterface $request, array $options) use ($handler, $fetchUrl) {
                    return $handler(self::redirect($request, $fetchUrl), $options);
                };
            });
        }
        self::$clientFetchUrl = $fetchUrl;
        return self::$client = new Client([
            'handler' => $stack,
            'connect_timeout' => 5,
            'headers' => ['User-Agent' => 'wkStats (https://wkstats.de)'],
        ]);
    }

    /** https://server3.webkicks.de/chat/active/text → {fetchUrl with 3}chat/active/text */
    private static function redirect(RequestInterface $request, string $fetchUrl): RequestInterface
    {
        $uri = $request->getUri();
        if (preg_match('/^server(\d)\.webkicks\.de$/', $uri->getHost(), $m) !== 1) {
            return $request;
        }
        $target = str_replace('{server}', $m[1], $fetchUrl) . ltrim($uri->getPath(), '/');
        if ($uri->getQuery() !== '') {
            $target .= '?' . $uri->getQuery();
        }
        return $request->withUri(new Uri($target));
    }
}
