<?php

declare(strict_types=1);

namespace WkStats\Tests\Support;

/**
 * Minimal HTTP client against the test web server. Keeps cookies itself (the session cookie is
 * "secure", which curl would not send over plain http), never follows redirects.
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

    /** The CSRF token of the session, read from a page with a form for logged-in chats. */
    public function csrfToken(): string
    {
        $page = $this->get('ucp')->body;
        if (preg_match('/name="token" value="([0-9a-f]+)"/', $page, $m) !== 1) {
            throw new \RuntimeException('No CSRF token found; logged in?');
        }
        return $m[1];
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

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    /**
     * @param non-empty-string $method
     * @param array<string, string> $headers
     */
    private function request(string $method, string $path, ?string $body, array $headers): Response
    {
        $ch = curl_init($this->server->url . ltrim($path, '/'));
        $responseHeaders = [];
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = "$name: $value";
        }
        if ($this->cookies !== []) {
            $headerLines[] = 'Cookie: ' . implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$responseHeaders) {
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
        $responseBody = curl_exec($ch);
        if ($responseBody === false) {
            throw new \RuntimeException("Request $method $path failed: " . curl_error($ch));
        }
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        foreach ($responseHeaders['set-cookie'] ?? [] as $cookie) {
            [$pair] = explode(';', $cookie, 2);
            [$name, $value] = array_map('trim', explode('=', $pair, 2));
            $expired = $value === 'deleted' || preg_match('/max-age=0/i', $cookie);
            // Deleting a cookie for another domain (legacy cookie cleanup) doesn't affect ours
            if ($expired && preg_match('/domain=/i', $cookie)) {
                continue;
            }
            if ($expired) {
                unset($this->cookies[$name]);
            } else {
                $this->cookies[$name] = $value;
            }
        }
        return new Response($status, $responseHeaders, (string)$responseBody);
    }
}
