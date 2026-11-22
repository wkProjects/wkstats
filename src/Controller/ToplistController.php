<?php

namespace WkStats\Controller;

use WkStats\Http\Response;
use WkStats\Toplist;
use WkStats\View;

/** Public list of the most active chats (/topliste). */
final class ToplistController
{
    public function show(): Response
    {
        return View::page('toplist.html.twig', ['entries' => Toplist::top(), 'days' => Toplist::DAYS]);
    }
}
