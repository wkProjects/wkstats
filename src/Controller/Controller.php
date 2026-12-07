<?php

declare(strict_types=1);

namespace WkStats\Controller;

use WkStats\App;
use WkStats\Http\Response;

/**
 * Base of the controllers. A controller method gets the route parameters and returns a Response.
 * Login is checked by the front controller (web/index.php) from the route options.
 */
abstract class Controller
{
    public function __construct(protected readonly App $app)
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
        return Response::redirect($this->app->path($route, $params) . ($query !== '' ? "?{$query}" : ''), $status);
    }

    /** A text field of the submitted form ('' if missing or not a string, e.g. name[]). */
    protected static function post(string $name): string
    {
        return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    }

    /**
     * An array field of the submitted form (name[]), elements that are not strings become ''. Keys are kept,
     * so the fields of one row can be looked up by the key of another field.
     *
     * @return array<int|string, string>
     */
    protected static function postList(string $name): array
    {
        $value = $_POST[$name] ?? [];
        return is_array($value) ? array_map(static fn (mixed $v): string => is_string($v) ? $v : '', $value) : [];
    }

    /** 1 if the checkbox was submitted as checked, else 0 (empty('') and empty('0') are false, as in the old pages). */
    protected static function checked(string $name): int
    {
        return !empty(self::post($name)) ? 1 : 0;
    }
}
