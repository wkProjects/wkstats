<?php

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WkStats\Url;

final class UrlTest extends TestCase
{
    public static function urls(): array
    {
        return [
            'https' => ['https://example.org/login', 'https://example.org/login'],
            'http, uppercase scheme, spaces' => [' HTTP://example.org ', 'HTTP://example.org'],
            'stored entity-encoded (legacy rows)' => ['https://example.org/?a=1&amp;b=2', 'https://example.org/?a=1&b=2'],
            'javascript' => ['javascript:alert(1)', ''],
            'data' => ['data:text/html,x', ''],
            'file path' => ['/etc/passwd', ''],
            'php stream wrapper' => ['php://filter/resource=x', ''],
            'quote injection' => ['https://"onmouseover=x', ''],
            'empty' => ['', ''],
        ];
    }

    #[DataProvider('urls')]
    public function testSafe(string $input, string $expected): void
    {
        $this->assertSame($expected, Url::safe($input));
    }

    protected function tearDown(): void
    {
        putenv('COOLIFY_URL');
        putenv('DDEV_PRIMARY_URL');
    }

    public function testSiteUsesFirstCoolifyUrl(): void
    {
        putenv('COOLIFY_URL=https://wkstats.de,https://www.wkstats.de');
        putenv('DDEV_PRIMARY_URL=https://wkstats.ddev.site');
        $this->assertSame('https://wkstats.de/', Url::site());
    }

    public function testSiteFallsBackToDdev(): void
    {
        putenv('COOLIFY_URL=');
        putenv('DDEV_PRIMARY_URL=https://wkstats.ddev.site');
        $this->assertSame('https://wkstats.ddev.site/', Url::site());
    }

    public function testSiteIsNullWithoutConfiguration(): void
    {
        putenv('COOLIFY_URL=');
        putenv('DDEV_PRIMARY_URL=');
        unset($_ENV['COOLIFY_URL'], $_ENV['DDEV_PRIMARY_URL'], $_SERVER['COOLIFY_URL'], $_SERVER['DDEV_PRIMARY_URL']);
        $this->assertNull(Url::site());
    }
}
