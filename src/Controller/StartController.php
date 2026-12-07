<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkStats\FeaturedChat;
use WkStats\News;
use WkStats\Session;

/** Start page: introduction for visitors; news and chat of the week for logged-in users. */
final class StartController extends Controller
{
    private const NEWS_COUNT = 10;

    public function show(): Response
    {
        $user = $this->app->user();
        if ($user === null) {
            return $this->page('start/visitor.html.twig');
        }

        $news = new News($this->app->db);
        $latest = $news->latest(self::NEWS_COUNT);
        // u_lastnews as it was at login: the notice stays for the whole session
        $hasNewNews = $latest !== [] && $latest[0]['id'] > (int)Session::value('u_lastnews');
        if ($latest !== []) {
            $news->markRead($user['id'], $latest[0]['id']);
        }

        return $this->page('start/member.html.twig', [
            'news' => $latest,
            'hasNewNews' => $hasNewNews,
            'featured' => (new FeaturedChat($this->app->db, $this->app->embed))->current(),
        ]);
    }
}
