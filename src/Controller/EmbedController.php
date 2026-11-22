<?php

namespace WkStats\Controller;

use WkStats\Embed;
use WkStats\EmbedImage;
use WkStats\Http\Response;

/**
 * Embeds that chats put on their pages, addressed by the chat's embed key (shown on /codes):
 *  - /textausgabe/<key>/<all|reg|guest>[/today]  JavaScript that writes the number
 *  - /graphic/<key>[_<colour>].png               image with the counts
 * The URLs are in the chats' announcements and must keep working exactly as the old rewrite rules took them
 * (see the routes in web/app.php). Valid answers may be cached as long as the counts are (Embed::TTL).
 */
final class EmbedController
{
    public function text(string $key, string $mode, string $today = ''): Response
    {
        $headers = ['Content-Type' => 'text/javascript; charset=utf-8'];
        $account = Embed::account($key);
        if ($account === null) {
            return new Response("document.write('Ungültiger Chat!');", 200, $headers);
        }
        $counts = Embed::counts($account['u_id']);
        $period = $today === '' ? 'total' : 'today';
        $logins = match (strtolower($mode)) {
            'reg' => $counts["{$period}_reg"],
            'guest' => $counts["{$period}_guest"],
            default => $counts[$period],
        };
        return new Response("document.write('$logins');", 200, $headers + Embed::cacheHeaders());
    }

    public function graphic(string $key, string $colour = ''): Response
    {
        $account = Embed::account($key);
        $chat = $account === null ? null : [
            'name' => $account['u_name'],
            'since' => $account['u_time'],
            'counts' => Embed::counts($account['u_id']),
        ];
        $headers = ['Content-Type' => 'image/png'] + ($chat === null ? [] : Embed::cacheHeaders());
        return new Response(EmbedImage::render($chat, $colour), 200, $headers);
    }
}
