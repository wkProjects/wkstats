<?php

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Http\Response;
use WkStats\Http\Router;

final class RouterTest extends TestCase
{
    private function router(): Router
    {
        return (new Router())
            ->get('/impressum', fn () => new Response('impressum'))
            ->get('/ucp/{note}', fn (string $note) => new Response("note=$note"))
            ->post('/login', fn () => new Response('login'))
            ->redirect('/impressum.php', '/impressum');
    }

    public function testMatchesPathWithAndWithoutTrailingSlash(): void
    {
        $this->assertSame('impressum', $this->router()->dispatch('GET', '/impressum')?->body);
        $this->assertSame('impressum', $this->router()->dispatch('GET', '/impressum/')?->body);
        $this->assertSame('impressum', $this->router()->dispatch('HEAD', '/impressum')?->body);
    }

    public function testPassesPlaceholdersAsArguments(): void
    {
        $this->assertSame('note=saved', $this->router()->dispatch('GET', '/ucp/saved')?->body);
        $this->assertNull($this->router()->dispatch('GET', '/ucp/a/b'));
    }

    public function testUnknownPathIsNull(): void
    {
        $this->assertNull($this->router()->dispatch('GET', '/impressumx'));
        $this->assertNull($this->router()->dispatch('GET', '/x/impressum'));
        $this->assertNull($this->router()->dispatch('GET', "/impressum\n"));
    }

    public function testWrongMethodIs405(): void
    {
        $response = $this->router()->dispatch('GET', '/login');
        $this->assertSame(405, $response?->status);
        $this->assertSame('POST', $response->headers['Allow']);
    }

    public function testRedirect(): void
    {
        $response = $this->router()->dispatch('GET', '/impressum.php');
        $this->assertSame(301, $response?->status);
        $this->assertSame('/impressum', $response->headers['Location']);
    }

    public function testControllerClassIsInstantiated(): void
    {
        $router = (new Router())->get('/x', [FakeController::class, 'show']);
        $this->assertSame('shown', $router->dispatch('GET', '/x')?->body);
    }

    public function testMembersOnlyRoutes(): void
    {
        $routes = fn (Router $router): Router => $router
            ->get('/codes', fn () => new Response('codes'), login: true)
            ->get('/impressum', fn () => new Response('impressum'));
        $visitor = $routes(new Router(fn () => new Response('login first', 403)));
        $member = $routes(new Router(fn () => null));

        $this->assertSame('login first', $visitor->dispatch('GET', '/codes')?->body);
        $this->assertSame('impressum', $visitor->dispatch('GET', '/impressum')?->body, 'public route not checked');
        $this->assertSame('codes', $member->dispatch('GET', '/codes')?->body);
    }

    public function testRegexRoutes(): void
    {
        $router = (new Router())->getMatching('#^/t/(?<key>[a-z]+)(?<today>/today)?#i', fn (string $key, string $today = '') => new Response("$key|$today"));
        $this->assertSame('abc|', $router->dispatch('GET', '/t/abc')?->body);
        $this->assertSame('ABC|/today', $router->dispatch('GET', '/T/ABC/today/more')?->body);
        $this->assertNull($router->dispatch('GET', '/t/1'));
    }

    public function testMembersOnlyRouteNeedsLoginCheck(): void
    {
        $this->expectException(\LogicException::class);
        (new Router())->get('/codes', fn () => new Response('codes'), login: true);
    }
}

final class FakeController
{
    public function show(): Response
    {
        return new Response('shown');
    }
}
