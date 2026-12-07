<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkStats\Toplist;

/** /topliste: the most active visible chats of the last Toplist::DAYS days. */
final class ToplistController extends Controller
{
    public function show(): Response
    {
        return $this->page('toplist.html.twig', ['entries' => (new Toplist($this->app->db))->top(), 'days' => Toplist::DAYS]);
    }
}
