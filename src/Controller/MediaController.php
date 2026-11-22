<?php

namespace WkStats\Controller;

use WkStats\Format;
use WkStats\Http\Response;
use WkStats\MediaStats;
use WkStats\View;

/** Public usage statistics over all chats (/mediadaten). */
final class MediaController
{
    public function show(): Response
    {
        return View::page('media/show.html.twig', [
            'age' => Format::existTime(MediaStats::age()),
            'columns' => MediaStats::columns(),
            'registeredEver' => MediaStats::registeredEver(),
            'chart' => MediaStats::chart(),
        ]);
    }
}
