<?php

namespace WkStats\Controller;

use WkStats\Http\Response;
use WkStats\View;

/** Error pages of the front controller. */
final class ErrorController
{
    public function notFound(): Response
    {
        return View::page('error.html.twig', [
            'heading' => 'Seite nicht gefunden',
            'message' => 'Diese Seite gibt es nicht (mehr). Über die Navigation oben findest du zurück.',
        ], 404);
    }

    /** Members-only page requested without login (login box in the sidebar, link to the registration). */
    public function notLoggedIn(): Response
    {
        return View::page('not_logged_in.html.twig', [], 403);
    }
}
