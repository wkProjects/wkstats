<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WkStats\App;

/**
 * Base of the controllers. A controller method gets the route parameters and returns a Response.
 * Login is checked by the front controller (web/index.php) from the route options.
 * Form fields and the query string come from the Request (Symfony HttpFoundation), never from $_POST or $_GET.
 */
abstract class Controller
{
    public function __construct(protected readonly App $app, protected readonly Request $request)
    {
    }

    /**
     * @param array<string, mixed> $vars
     */
    protected function page(string $template, array $vars = [], int $status = 200): Response
    {
        return $this->app->view()->page($template, $vars, $status);
    }

    /**
     * Redirect to a named route (App::path()). Use 303 after a successful POST, so reloading the page doesn't
     * submit the form again. $query is appended as is, e.g. "gespeichert" for "/ucp?gespeichert".
     *
     * @param array<string, string|int> $params
     */
    protected function redirectToRoute(string $route, array $params = [], int $status = 302, string $query = ''): Response
    {
        return new RedirectResponse($this->app->path($route, $params) . ($query !== '' ? "?{$query}" : ''), $status);
    }

    /**
     * A text field of the submitted form ('' if missing or not a string, e.g. name[]). Read through all(), as
     * InputBag::get() throws on arrays.
     */
    protected function post(string $name): string
    {
        $value = $this->request->request->all()[$name] ?? null;
        return is_string($value) ? $value : '';
    }

    /** A parameter of the query string, or null if missing or not a string (e.g. name[]). */
    protected function query(string $name): ?string
    {
        $value = $this->request->query->all()[$name] ?? null;
        return is_string($value) ? $value : null;
    }

    /**
     * An array field of the submitted form (name[]), elements that are not strings become ''. Keys are kept,
     * so the fields of one row can be looked up by the key of another field.
     *
     * @return array<int|string, string>
     */
    protected function postList(string $name): array
    {
        $value = $this->request->request->all()[$name] ?? [];
        return is_array($value) ? array_map(static fn (mixed $v): string => is_string($v) ? $v : '', $value) : [];
    }

    /** 1 if the checkbox was submitted as checked, else 0 (empty('') and empty('0') are false, as in the old pages). */
    protected function checked(string $name): int
    {
        return !empty($this->post($name)) ? 1 : 0;
    }
}
