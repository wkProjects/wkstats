<?php

namespace WkStats\Controller;

use WkStats\Embed;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\View;

/** /codes: the counting script and the embed codes (text output, graphic) for the logged-in chat. Members only. */
final class CodesController
{
    /** Labels for the colours of the graphic embed (EmbedImage::COLOURS): URL value => label */
    public const GRAPHIC_COLOURS = [
        'aqua' => 'Aqua', 'braun' => 'Braun', 'hellblau' => 'Hellblau', 'blau' => 'Blau', 'gelb' => 'Gelb',
        'hellgrau' => 'Hellgrau', 'dunkelgrau' => 'Dunkelgrau', 'dunkelgruen' => 'Dunkelgrün', 'gruen' => 'Grün',
        'lila' => 'Lila', 'oliv' => 'Oliv', 'orange' => 'Orange', 'pink' => 'Pink', 'rose' => 'Rose', 'rot' => 'Rot',
        'weiss' => 'Weiss', 'schwarz' => 'Schwarz',
    ];

    public static function show(): Response
    {
        $user = Layout::member();
        return View::page('members/codes.html.twig', [
            'key' => (string)Embed::keyOf($user['id']),
            'colours' => self::GRAPHIC_COLOURS,
        ]);
    }
}
