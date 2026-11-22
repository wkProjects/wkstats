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
}

final class FakeController
{
    public function show(): Response
    {
        return new Response('shown');
    }
}
