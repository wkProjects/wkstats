<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Request;
use WkProjects\WebCore\Http\Controller as BaseController;
use WkProjects\WebCore\View;
use WkStats\App;

/**
 * Base of the controllers. A controller method gets the route parameters and returns a Response.
 * Login is checked by the front controller (web/index.php) from the route options.
 * Form fields and the query string come from the Request (Symfony HttpFoundation), never from $_POST or $_GET.
 */
abstract class Controller extends BaseController
{
    public function __construct(protected readonly App $app, Request $request)
    {
        parent::__construct($request);
    }

    protected function view(): View
    {
        return $this->app->view();
    }

    protected function path(string $route, array $params = []): string
    {
        return $this->app->path($route, $params);
    }
}
