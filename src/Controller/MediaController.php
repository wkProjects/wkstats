<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkStats\Format;
use WkStats\MediaStats;

/** /mediadaten: public figures over all chats (Mediadaten). */
final class MediaController extends Controller
{
    public function show(): Response
    {
        $stats = new MediaStats($this->app->db);
        return $this->page('media/show.html.twig', [
            'age' => Format::existTime(MediaStats::age()),
            'columns' => $stats->columns(),
            'registeredEver' => $stats->registeredEver(),
            'chart' => $stats->chart(),
        ]);
    }
}
