<?php

namespace WkStats\Controller;

use WkStats\Http\Response;
use WkStats\View;

/** Static legal pages. */
final class LegalController
{
    public function impressum(): Response
    {
        return View::page('legal/impressum.html.twig');
    }

    public function datenschutz(): Response
    {
        return View::page('legal/datenschutz.html.twig');
    }

    public function nutzungsbedingungen(): Response
    {
        return View::page('legal/nutzungsbedingungen.html.twig');
    }
}
