<?php

namespace WkStats\Http;

/**
 * Maps method + path to a handler. Paths are written like "/ucp/{note}"; a placeholder matches one
 * path segment and is passed to the handler as a named argument. A trailing slash is ignored,
 * HEAD is answered like GET.
 *
 * Routes added with login: true are members-only: before their handler runs, the $loginCheck given to
 * the constructor is called; if it returns a Response (e.g. the "not logged in" page), that is sent instead.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, handler: callable|array{class-string, string}, login: bool}> */
    private array $routes = [];

    /** @param (\Closure(): ?Response)|null $loginCheck null if the visitor is logged in, otherwise the response to send */
    public function __construct(private readonly ?\Closure $loginCheck = null)
    {
    }

    /** @param callable|array{class-string, string} $handler [Controller::class, 'method'] or a callable */
    public function get(string $path, callable|array $handler, bool $login = false): self
    {
        return $this->add('GET', $path, $handler, $login);
    }

    /** @param callable|array{class-string, string} $handler */
    public function post(string $path, callable|array $handler, bool $login = false): self
    {
        return $this->add('POST', $path, $handler, $login);
    }

    /** Permanent redirect, e.g. from an old physical URL like /impressum.php. */
    public function redirect(string $from, string $to): self
    {
        return $this->add('GET', $from, fn (): Response => Response::redirect($to, 301));
    }

    /** @param callable|array{class-string, string} $handler */
    private function add(string $method, string $path, callable|array $handler, bool $login = false): self
    {
        if ($login && $this->loginCheck === null) {
            throw new \LogicException("Members-only route $path needs a router with a login check");
        }
        $segments = array_map(
            fn (string $s): string => preg_match('/^\{(\w+)\}$/', $s, $m) ? "(?<{$m[1]}>[^/]+)" : preg_quote($s, '#'),
            explode('/', trim($path, '/')),
        );
        $this->routes[] = ['method' => $method, 'pattern' => '#^/' . implode('/', $segments) . '/?$#D', 'handler' => $handler, 'login' => $login];
        return $this;
    }

    /** Response of the matching route; null if no route matches the path (404). */
    public function dispatch(string $method, string $path): ?Response
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            if ($route['login'] && $this->loginCheck !== null) {
                $denied = ($this->loginCheck)();
                if ($denied !== null) {
                    return $denied;
                }
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler = $route['handler'];
            if (is_array($handler) && is_string($handler[0])) {
                $handler = [new $handler[0](), $handler[1]];
            }
            return $handler(...$params);
        }
        if ($allowed) {
            return new Response('', 405, ['Allow' => implode(', ', array_unique($allowed))]);
        }
        return null;
    }
}
