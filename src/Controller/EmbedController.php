<?php

declare(strict_types=1);

namespace WkStats\Controller;

use WkStats\Embed;
use WkStats\EmbedImage;
use WkStats\Http\Response;

/**
 * Embeds that chats put on their pages, addressed by the chat's embed key (shown on /codes):
 *  - /textausgabe/<key>/<all|reg|guest>[/today]  JavaScript that writes the number
 *  - /graphic/<key>[_<colour>].png               image with the counts
 * The URLs are in the chats' announcements and must keep working exactly as the old rewrite rules took them
 * (see the routes in config/routes.php). Valid answers may be cached as long as the counts are (Embed::TTL).
 */
final class EmbedController extends Controller
{
    public function text(string $key, string $mode, string $today = ''): Response
    {
        $headers = ['Content-Type' => 'text/javascript; charset=utf-8'];
        $account = $this->app->embed->account($key);
        if ($account === null) {
            return new Response("document.write('Ungültiger Chat!');", 200, $headers);
        }
        $counts = $this->app->embed->counts($account['u_id'])[$today === '' ? 'total' : 'today'];
        $logins = $counts[match (strtolower($mode)) {
            'reg' => 'regs',
            'guest' => 'guests',
            default => 'all',
        }];
        return new Response("document.write('$logins');", 200, $headers + Embed::CACHE_HEADERS);
    }

    public function graphic(string $key, string $colour = ''): Response
    {
        $account = $this->app->embed->account($key);
        $chat = $account === null ? null : [
            'name' => $account['u_name'],
            'since' => $account['u_time'],
            'counts' => $this->app->embed->counts($account['u_id']),
        ];
        $headers = ['Content-Type' => 'image/png'] + ($chat === null ? [] : Embed::CACHE_HEADERS);
        return new Response(EmbedImage::render($chat, $colour), 200, $headers);
    }
}
