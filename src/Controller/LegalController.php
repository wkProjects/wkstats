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
}
