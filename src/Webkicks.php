<?php

namespace WkStats;

/**
 * Requests from our server to Webkicks: does a chat exist (registration, cron/cleanup_chats.php), how many
 * users are online (chat of the week). Links for visitors always point to the real Webkicks; only these
 * server-side requests go to WEBKICKS_FETCH_URL if it is set (the tests point it at a fake, see
 * tests/Support/router.php), with "{server}" replaced by the server number.
 */
final class Webkicks
{
    /** The Webkicks chat servers */
    public const SERVERS = [1, 2, 3, 4];

    private const DEFAULT_URL = 'https://server{server}.webkicks.de/';

    /** Regex character class for the server number in a chat address, e.g. "[1234]" */
    public static function serverPattern(): string
    {
        return '[' . implode('', self::SERVERS) . ']';
    }

    /** Address of a chat (or a page below it, e.g. "active/text") for a request from our server. */
    public static function fetchUrl(int $server, string $chat, string $path = ''): string
    {
        $base = ($_ENV['WEBKICKS_FETCH_URL'] ?? '') !== '' ? $_ENV['WEBKICKS_FETCH_URL'] : self::DEFAULT_URL;
        return str_replace('{server}', (string)$server, $base) . rawurlencode($chat) . ($path === '' ? '' : "/$path");
    }

    /**
     * GET with redirects. Returns the status of the last response (0 on a network error or timeout) and the body.
     *
     * @return array{status: int, body: string}
     */
    public static function get(string $url, int $timeout): array
    {
        $context = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true]]);
        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (http_get_last_response_headers() ?? [] as $header) {
            // After redirects there are several status lines; the last one counts
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $m)) {
                $status = (int)$m[1];
            }
        }
        return ['status' => $body === false ? 0 : $status, 'body' => (string)$body];
    }

    /**
     * What Webkicks says about a chat: 'ok', 'missing' (404), 'locked' ("Chat gesperrt.") or 'unknown'
     * (other status, network error). Webkicks chat names are case-sensitive.
     *
     * @return 'ok'|'missing'|'locked'|'unknown'
     */
    public static function chatState(int $server, string $chat, int $timeout = 5): string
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
