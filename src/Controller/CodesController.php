<?php

namespace WkStats\Controller;

use WkStats\Embed;
use WkStats\EmbedImage;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\View;

/** /codes: the counting script and the embed codes (text output, graphic) for the logged-in chat. Members only. */
final class CodesController
{
    public static function show(): Response
    {
        $user = Layout::member();
        return View::page('members/codes.html.twig', [
            'key' => (string)Embed::keyOf($user['id']),
            'colours' => array_map(fn (array $colour): string => $colour[2], EmbedImage::COLOURS),   // URL value => label
        ]);
    }
}
