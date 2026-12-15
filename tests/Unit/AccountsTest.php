<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use wkprojects\wkapi\ChatName;

final class AccountsTest extends TestCase
{
    public function testDatabaseChecksChatNamesLikeWkApi(): void
    {
        // the CHECK constraint chat_name on chats.chat (migrations/0008-split-users-and-chats.sql)
        $schema = (string)file_get_contents(__DIR__ . '/../../schema.sql');
        $this->assertStringContainsString("`chat` collate utf8mb4_bin regexp '" . ChatName::CANONICAL_PATTERN . "'", $schema);
    }
}
