<?php

namespace WkStats\Controller;

use WkStats\FeaturedChat;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\News;
use WkStats\View;

/** Start page: introduction for visitors; news and chat of the week for logged-in users. */
final class StartController
{
    private const NEWS_COUNT = 10;

    public static function show(): Response
    {
        $user = Layout::user();
        if ($user === null) {
            return View::page('start/visitor.html.twig');
        }

        $news = News::latest(self::NEWS_COUNT);
        // u_lastnews as it was at login: the notice stays for the whole session
        $hasNewNews = $news !== [] && $news[0]['id'] > (int)($_SESSION['u_lastnews'] ?? 0);
        if ($news !== []) {
            News::markRead($user['id'], $news[0]['id']);
        }

        return View::page('start/member.html.twig', [
            'news' => $news,
            'hasNewNews' => $hasNewNews,
            'featured' => FeaturedChat::current(),
        ]);
    }
}
