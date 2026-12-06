<?php

declare(strict_types=1);

namespace WkStats\Tests\Support;

/**
 * Fake Webkicks servers behind /__webkicks/{server}/ (WEBKICKS_FETCH_URL), answering the server-side
 * lookups of WkStats\Webkicks: /{chat}/ and /{chat}/active/text.
 *
 * - chats named "gibtsnicht…" don't exist (404), chats named "gesperrt…" are blocked
 * - every other chat exists in lower case and has nobody online
 * - like Webkicks, an address in other case without the slash after the chat is a 404 (see webkicks.md)
 */
final class FakeWebkicks
{
    /**
     * @param array<string, string> $post
     * @return array{int, string, string} status, content type, body
     */
    public static function handle(string $method, string $path, array $post): array
    {
        if (preg_match('#^/([^/]+)(/active/text)?/?$#', $path, $m) !== 1) {
            return [404, 'text/plain', 'Not Found'];
        }
        $chat = rawurldecode($m[1]);
        if (str_starts_with($chat, 'gibtsnicht') || ($chat !== strtolower($chat) && !str_ends_with($path, '/'))) {
            return [404, 'text/plain', 'Not Found'];
        }
        if (($m[2] ?? '') !== '') {
            // Unknown chats answer with status 200 and a text, not with a number (see FeaturedChat::online())
            return [200, 'text/plain', 'Ungültiger Chatname'];
        }
        return [200, 'text/html', str_starts_with($chat, 'gesperrt') ? 'Chat gesperrt.' : "<title>{$chat}</title>"];
    }
}
