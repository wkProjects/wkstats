<?php

declare(strict_types=1);

namespace WkStats\Tests\Support;

/**
 * Minimal HTTP client against the test web server. Keeps the cookies itself (the session cookie is
 * "secure", which curl would not send over plain http) and never follows redirects.
 */
final class Browser
{
    /** @var array<string, string> */
    private array $cookies = [];

    public function __construct(private readonly WebServer $server)
    {
    }

    /** @param array<string, string> $headers */
    public function get(string $path, array $headers = []): Response
    {
        return $this->request('GET', $path, null, $headers);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    public function post(string $path, array $data, array $headers = []): Response
    {
        return $this->request('POST', $path, http_build_query($data), $headers);
    }

    /**
     * POST with the session's CSRF token, which the forms of routes with login: true require.
     *
     * @param array<string, mixed> $data
     */
    public function submit(string $path, array $data): Response
    {
        return $this->post($path, $data + ['token' => $this->csrfToken()]);
    }

    public function login(string $nick = TestDatabase::NICK, string $password = TestDatabase::PASSWORD): Response
    {
        return $this->post('login', ['nickname' => $nick, 'password' => $password]);
    }

    /** The logout button in the sidebar */
    public function logout(): Response
    {
        return $this->post('logout', []);
    }

    /** The CSRF token of the session, read from a page with a form of a route with login: true. */
    public function csrfToken(): string
    {
        $page = $this->get('ucp')->body;
        if (preg_match('/name="token" value="([0-9a-f]+)"/', $page, $m) !== 1) {
            throw new \RuntimeException('No CSRF token found; logged in?');
        }
        return $m[1];
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    /**
     * Requests sent at the same time (one connection each), to test what happens when they overlap. The test
     * server runs PHP_CLI_SERVER_WORKERS requests at once; requests that call the server themselves (the fake
     * Webkicks) need a worker left for that.
     *
     * @param list<array{self, 'GET'|'POST', string, array<string, mixed>, array<string, string>}> $requests
     *        browser, method, path, POST data, request headers
     * @return list<Response> in the order of $requests
     */
    public static function atOnce(array $requests): array
    {
        $multi = curl_multi_init();
        $pending = [];
        foreach ($requests as [$browser, $method, $path, $data, $requestHeaders]) {
            $headers = [];
            $ch = $browser->handle($method, $path, $method === 'POST' ? http_build_query($data) : null, $requestHeaders, $headers);
            curl_multi_add_handle($multi, $ch);
            $pending[] = [$browser, $ch, &$headers];
            unset($headers);
        }
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running > 0) {
                curl_multi_select($multi);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $responses = [];
        foreach ($pending as [$browser, $ch, $headers]) {
            $responses[] = $browser->finish($ch, curl_multi_getcontent($ch), $headers);
            curl_multi_remove_handle($multi, $ch);
        }
        return $responses;
    }

    /**
     * Sends a request and returns at once, while the server works on it: the test can do something meanwhile
     * (e.g. hold a lock the request waits for). Call the returned function for the response.
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $post null for GET
     * @return \Closure(): Response
     */
    public function begin(string $path, array $headers = [], ?array $post = null): \Closure
    {
        $multi = curl_multi_init();
        $responseHeaders = [];
        $ch = $this->handle($post === null ? 'GET' : 'POST', $path, $post === null ? null : http_build_query($post), $headers, $responseHeaders);
        curl_multi_add_handle($multi, $ch);
        // Until the request is sent: curl_multi_exec only does what can be done without waiting
        $deadline = microtime(true) + 5;
        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi, 0.01);
        } while ((int)curl_getinfo($ch, CURLINFO_REQUEST_SIZE) === 0 && $running > 0 && microtime(true) < $deadline);

        return function () use ($multi, $ch, &$responseHeaders): Response {
            do {
                $status = curl_multi_exec($multi, $running);
                if ($running > 0) {
                    curl_multi_select($multi);
                }
            } while ($running > 0 && $status === CURLM_OK);
            $response = $this->finish($ch, curl_multi_getcontent($ch), $responseHeaders);
            curl_multi_remove_handle($multi, $ch);
            return $response;
        };
    }

    /**
     * @param non-empty-string $method
     * @param array<string, string> $headers
     */
    private function request(string $method, string $path, ?string $body, array $headers): Response
    {
        $responseHeaders = [];
        $ch = $this->handle($method, $path, $body, $headers, $responseHeaders);
        $responseBody = curl_exec($ch);
        if (!is_string($responseBody)) {
            throw new \RuntimeException("Request {$method} {$path} failed: " . curl_error($ch));
        }
        return $this->finish($ch, $responseBody, $responseHeaders);
    }

    /**
     * @param non-empty-string $method
     * @param array<string, string> $headers
     * @param array<string, list<string>> $responseHeaders filled while the response arrives
     */
    private function handle(string $method, string $path, ?string $body, array $headers, array &$responseHeaders): \CurlHandle
    {
        $ch = curl_init($this->server->url . ltrim($path, '/'));
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = "{$name}: {$value}";
        }
        if ($this->cookies !== []) {
            $headerLines[] = 'Cookie: ' . implode('; ', array_map(
                static fn (string $name, string $value): string => "{$name}={$value}",
                array_keys($this->cookies),
                $this->cookies,
            ));
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($name))][] = trim($value);
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        return $ch;
    }

    /** @param array<string, list<string>> $responseHeaders */
    private function finish(\CurlHandle $ch, ?string $responseBody, array $responseHeaders): Response
    {
        if ($responseBody === null || curl_errno($ch) !== 0) {
            throw new \RuntimeException('Request failed: ' . curl_error($ch));
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        foreach ($responseHeaders['set-cookie'] ?? [] as $cookie) {
            [$pair] = explode(';', $cookie, 2);
            [$name, $value] = array_map('trim', explode('=', $pair, 2) + [1 => '']);
            $expired = $value === '' || $value === 'deleted' || preg_match('/max-age=0|expires=Thu, 01[ -]Jan[ -]1970/i', $cookie) === 1;
            // deleting a cookie for another domain (legacy cookie cleanup) doesn't affect ours
            if ($expired && preg_match('/domain=/i', $cookie) === 1) {
                continue;
            }
            if ($expired) {
                unset($this->cookies[$name]);
            } else {
                $this->cookies[$name] = $value;
            }
        }
        return new Response($status, $responseHeaders, $responseBody);
    }
}
