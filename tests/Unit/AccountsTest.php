<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use wkprojects\wkapi\ChatName;
use WkStats\Accounts;

final class AccountsTest extends TestCase
{
    /** @return array<string, array{string, ?array{server: ?int, name: string}}> */
    public static function inputs(): array
    {
        return [
            'name' => ['kaffee', ['server' => null, 'name' => 'kaffee']],
            'spaces around' => ['  kaffee ', ['server' => null, 'name' => 'kaffee']],
            'trailing slash' => ['kaffee/', ['server' => null, 'name' => 'kaffee']],
            'leading slash' => ['/kaffee', ['server' => null, 'name' => 'kaffee']],
            'slashes around' => ['//kaffee/', ['server' => null, 'name' => 'kaffee']],
            'address' => ['https://server2.webkicks.de/kaffee/', ['server' => 2, 'name' => 'kaffee']],
            'address with path' => ['http://server1.webkicks.de/kaffee_klatsch-1/chat_st/', ['server' => 1, 'name' => 'kaffee_klatsch-1']],
            'capitals' => ['https://server1.webkicks.de/Kaffee_Klatsch-1/', ['server' => 1, 'name' => 'kaffee_klatsch-1']],
            'without scheme' => ['server3.webkicks.de/quiz', ['server' => 3, 'name' => 'quiz']],
            'without server' => ['webkicks.de/quiz', ['server' => null, 'name' => 'quiz']],
            'slash inside' => ['a/b', null],
            'shortest' => ['abc', ['server' => null, 'name' => 'abc']],
            'longest' => [str_repeat('a', 20), ['server' => null, 'name' => str_repeat('a', 20)]],
            'too short' => ['ab', null],
            'starts with a dash' => ['-kaffee', null],
            'ends with an underscore' => ['kaffee_', null],
            'too long' => [str_repeat('a', 21), null],
            'other characters' => ['kaffee klatsch', null],
            'other site' => ['https://example.org/kaffee', null],
            'empty' => ['', null],
        ];
    }

    public function testDatabaseChecksChatNamesLikeWkApi(): void
    {
        // the CHECK constraint chat_name on userData.u_chat (migrations/0003-tighten-chat-name-check.sql)
        $schema = (string)file_get_contents(__DIR__ . '/../../schema.sql');
        $this->assertStringContainsString("`u_chat` collate utf8mb4_bin regexp '" . ChatName::CANONICAL_PATTERN . "'", $schema);
    }

    /** @param ?array{server: ?int, name: string} $expected */
    #[DataProvider('inputs')]
    public function testParseChat(string $input, ?array $expected): void
    {
        $this->assertSame($expected, Accounts::parseChat($input));
    }
}
