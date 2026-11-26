<?php

declare(strict_types=1);

namespace WkStats;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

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

    private static ?HttpClientInterface $client = null;

    /** Regex character class for the server number in a chat address, e.g. "[1234]" */
    public static function serverPattern(): string
    {
        return '[' . implode('', self::SERVERS) . ']';
    }

    /** Address of a chat (or a page below it, e.g. "active/text") for a request from our server. */
    public static function fetchUrl(int $server, string $chat, string $path = ''): string
    {
        // The real environment first: the PHP CLI often has no $_ENV (variables_order without "E"), and the tests
        // must never reach the real Webkicks because of that. $_ENV for a local .env.
        $configured = getenv('WEBKICKS_FETCH_URL') ?: ($_ENV['WEBKICKS_FETCH_URL'] ?? '');
        $base = is_string($configured) && $configured !== '' ? $configured : self::DEFAULT_URL;
        return str_replace('{server}', (string)$server, $base) . rawurlencode($chat) . ($path === '' ? '' : "/$path");
    }

    /**
     * GET with redirects. Returns the status of the last response (0 on a network error or timeout) and the body.
     * $timeout limits the whole request, connecting and redirects included, so a page waits at most that long.
     *
     * @return array{status: int, body: string}
     */
    public static function get(string $url, float $timeout): array
    {
        // One client per process: cron:cleanup-chats asks about every chat and can reuse connections
        self::$client ??= HttpClient::create();
        try {
            $response = self::$client->request('GET', $url, ['timeout' => $timeout, 'max_duration' => $timeout]);
            // false: 4xx/5xx are answers too (404 = chat doesn't exist), not exceptions
            return ['status' => $response->getStatusCode(), 'body' => $response->getContent(false)];
        } catch (TransportExceptionInterface) {
            return ['status' => 0, 'body' => ''];
        }
    }

    /**
     * What Webkicks says about a chat: 'ok', 'missing' (404), 'locked' ("Chat gesperrt.") or 'unknown'
     * (other status, network error). Webkicks chat names are case-sensitive.
     *
     * @return 'ok'|'missing'|'locked'|'unknown'
     */
    public static function chatState(int $server, string $chat, float $timeout = 5): string
    {
        return self::state(self::get(self::fetchUrl($server, $chat), $timeout));
    }

    /**
     * chatState() of a response from get() for a chat's address.
     *
     * @param array{status: int, body: string} $response
     * @return 'ok'|'missing'|'locked'|'unknown'
     */
    public static function state(array $response): string
    {
        ['status' => $status, 'body' => $body] = $response;
        return match (true) {
            $status === 404 => 'missing',
            $status === 200 && str_contains($body, 'Chat gesperrt.') => 'locked',
            $status === 200 => 'ok',
            default => 'unknown',
        };
    }
}
