<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WkStats\Webkicks;

final class WebkicksTest extends TestCase
{
    /** @return iterable<string, array{list<Response|\Throwable>, string}> as recorded on Webkicks */
    public static function responses(): iterable
    {
        $toChat = new Response(301, ['Location' => 'https://server2.webkicks.de/testchat/']);
        $toStart = new Response(301, ['Location' => 'https://www.webkicks.de/']);
        // known chats redirect /testchat to /testchat/
        yield 'known chat' => [[$toChat, new Response(200, [], '<title>testchat</title>')], 'ok'];
        yield 'without redirect' => [[new Response(200, [], '')], 'ok'];
        yield 'locked' => [[$toChat, new Response(200, [], 'Chat gesperrt.')], 'locked'];
        yield 'unknown chat' => [[new Response(404)], 'missing'];
        // unknown chats redirect /testchat/ to the start page
        yield 'redirect to the start page' => [[$toStart, new Response(200, [], '<title>Webkicks</title>')], 'missing'];
        yield 'other chat' => [[new Response(301, ['Location' => 'https://server2.webkicks.de/othertestchat/']), new Response(200)], 'missing'];
        yield 'server error' => [[new Response(503)], 'unknown'];
        yield 'network error' => [[new ConnectException('timeout', new Request('GET', '/'))], 'unknown'];
    }

    public function testAsksForTheChatInLowerCase(): void
    {
        self::assertStringEndsWith('/kaffee', Webkicks::fetchUrl(1, 'Kaffee'));
        self::assertStringEndsWith('/kaffee/active/text', Webkicks::fetchUrl(1, 'KAFFEE', 'active/text'));

        $mock = new MockHandler([
            new Response(301, ['Location' => 'https://server2.webkicks.de/testchat/']),
            new Response(200, [], '<title>testchat</title>'),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);
        self::assertSame('ok', Webkicks::chatState(2, 'TestChat', client: $client));
        self::assertSame('/testchat/', (string) $mock->getLastRequest()?->getUri()->getPath());
    }

    /** @param list<Response|\Throwable> $answers */
    #[DataProvider('responses')]
    public function testChatState(array $answers, string $state): void
    {
        $client = new Client(['handler' => HandlerStack::create(new MockHandler($answers))]);
        self::assertSame($state, Webkicks::chatState(2, 'testchat', client: $client));
    }

    public function testChatStateRejectsUnknownServerAndInvalidChat(): void
    {
        $client = new Client(['handler' => HandlerStack::create(new MockHandler())]);
        self::assertSame('unknown', Webkicks::chatState(5, 'testchat', client: $client));
        self::assertSame('unknown', Webkicks::chatState(2, 'ab', client: $client));
    }

    public function testOnlineCount(): void
    {
        $mock = new MockHandler([
            new Response(200, [], " 14\n"),
            new Response(200, [], 'Ungültiger Chatname'),
            new Response(503),
        ]);
        $client = new Client(['handler' => HandlerStack::create($mock)]);

        self::assertSame(14, Webkicks::onlineCount(2, 'TestChat', client: $client));
        self::assertSame('/testchat/active/text', (string) $mock->getLastRequest()?->getUri()->getPath());
        self::assertNull(Webkicks::onlineCount(2, 'nochat', client: $client));
        self::assertNull(Webkicks::onlineCount(2, 'testchat', client: $client));
        self::assertNull(Webkicks::onlineCount(5, 'testchat', client: $client));
    }
}
