<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkStats\EmbedImage;

/** /codes: the counting script and the embed codes (text output, graphic) for the logged-in chat. Members only. */
final class CodesController extends Controller
{
    public function show(): Response
    {
        return $this->page('members/codes.html.twig', [
            'key' => (string)$this->app->embed->keyOf($this->app->memberChat()['id']),
            'colours' => array_map(fn (array $colour): string => $colour[2], EmbedImage::COLOURS),   // URL value => label
        ]);
    }
}
