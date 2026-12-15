<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkStats\Embed;
use WkStats\EmbedImage;

/**
 * Embeds that chats put on their pages, addressed by the chat's embed key (shown on /codes):
 *  - /textausgabe/<key>/<all|reg|guest>[/today]  JavaScript that writes the number
 *  - /graphic/<key>[_<colour>].png               image with the counts
 * Valid answers may be cached as long as the counts are (Embed::TTL).
 */
final class EmbedController extends Controller
{
    public function text(string $key, string $mode, string $today = ''): Response
    {
        $headers = ['Content-Type' => 'text/javascript; charset=utf-8'];
        $chat = $this->app->embed->chat($key);
        if ($chat === null) {
            return new Response("document.write('Ungültiger Chat!');", 200, $headers);
        }
        $counts = $this->app->embed->counts($chat['id'])[$today === '' ? 'total' : 'today'];
        $logins = $counts[match (strtolower($mode)) {
            'reg' => 'regs',
            'guest' => 'guests',
            default => 'all',
        }];
        return new Response("document.write('$logins');", 200, $headers + Embed::CACHE_HEADERS);
    }

    public function graphic(string $key, string $colour = ''): Response
    {
        $chat = $this->app->embed->chat($key);
        $image = $chat === null ? null : [
            'name' => $chat['name'],
            'since' => $chat['counting_since'],
            'counts' => $this->app->embed->counts($chat['id']),
        ];
        $headers = ['Content-Type' => 'image/png'] + ($image === null ? [] : Embed::CACHE_HEADERS);
        return new Response(EmbedImage::render($image, $colour), 200, $headers);
    }
}
