<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WkStats\Webkicks;

final class WebkicksTest extends TestCase
{
    /** @return iterable<string, array{array{status: int, body: string, url: string}, string}> as recorded on Webkicks */
    public static function responses(): iterable
    {
        $chat = 'https://server2.webkicks.de/testchat/';
        // known chats redirect /testchat to /testchat/
        yield 'known chat' => [['status' => 200, 'body' => '<title>testchat</title>', 'url' => $chat], 'ok'];
        yield 'without redirect' => [['status' => 200, 'body' => '', 'url' => 'http://127.0.0.1/__webkicks/2/testchat'], 'ok'];
        yield 'locked' => [['status' => 200, 'body' => 'Chat gesperrt.', 'url' => $chat], 'locked'];
        yield 'unknown chat' => [['status' => 404, 'body' => '', 'url' => 'https://server2.webkicks.de/testchat'], 'missing'];
        // unknown chats redirect /testchat/ to the start page
        yield 'redirect to the start page' => [['status' => 200, 'body' => '<title>Webkicks</title>', 'url' => 'https://www.webkicks.de/'], 'missing'];
        yield 'other chat' => [['status' => 200, 'body' => '', 'url' => 'https://server2.webkicks.de/othertestchat/'], 'missing'];
        yield 'server error' => [['status' => 503, 'body' => '', 'url' => $chat], 'unknown'];
        yield 'network error' => [['status' => 0, 'body' => '', 'url' => ''], 'unknown'];
    }

    public function testAsksForTheChatInLowerCase(): void
    {
        self::assertStringEndsWith('/kaffee', Webkicks::fetchUrl(1, 'Kaffee'));
        self::assertStringEndsWith('/kaffee/active/text', Webkicks::fetchUrl(1, 'KAFFEE', 'active/text'));
        self::assertSame('ok', Webkicks::state(['status' => 200, 'body' => '', 'url' => 'https://server2.webkicks.de/testchat/'], 'TestChat'));
    }

    /** @param array{status: int, body: string, url: string} $response */
    #[DataProvider('responses')]
    public function testState(array $response, string $state): void
    {
        self::assertSame($state, Webkicks::state($response, 'testchat'));
    }
}
