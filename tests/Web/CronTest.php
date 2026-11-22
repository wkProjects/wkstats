<?php

namespace WkStats\Tests\Web;

use PHPUnit\Framework\Attributes\DataProvider;
use WkStats\Tests\Support\TestDatabase;
use WkStats\Tests\Support\WebTestCase;

/** Cron scripts that don't need the internet run cleanly from the command line. */
final class CronTest extends WebTestCase
{
    public static function scripts(): array
    {
        $scripts = ['chatderwoche.php', 'password_resets.php'];
        return array_combine($scripts, array_map(fn ($s) => [$s], $scripts));
    }

    #[DataProvider('scripts')]
    public function testRunsCleanly(string $script): void
    {
        $this->runCron($script);
    }

    public function testChatOfTheWeekIsChosen(): void
    {
        $this->runCron('chatderwoche.php');
        $this->assertNotNull(TestDatabase::row("SELECT c_u_id FROM cotd WHERE c_time > UNIX_TIMESTAMP() - 60"));
    }

    public function testNoChatOfTheWeekWithoutRecentLogins(): void
    {
        TestDatabase::reset();
        TestDatabase::pdo()->exec("DELETE FROM logins; DELETE FROM cotd");
        $this->runCron('chatderwoche.php');
        $this->assertNull(TestDatabase::row("SELECT c_u_id FROM cotd"));
        TestDatabase::reset();
    }
}
