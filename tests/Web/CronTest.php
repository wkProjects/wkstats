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
        $scripts = ['chatderwoche.php', 'reset_tlogins.php', 'optimize.php', 'password_resets.php'];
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
        $this->assertNotNull(TestDatabase::row("SELECT c_u_id FROM cotd"));
    }
}
