<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Cache;

final class CacheTest extends TestCase
{
    public function testComputesOnceAndThenUsesTheCache(): void
    {
        if (!Cache::available()) {
            $this->markTestSkipped('APCu not available (run with: php -d apc.enable_cli=1 vendor/bin/phpunit, or composer test)');
        }
        $key = 'test-' . bin2hex(random_bytes(4));
        $first = Cache::remember($key, 60, fn () => bin2hex(random_bytes(8)));
        $this->assertSame($first, Cache::remember($key, 60, fn () => bin2hex(random_bytes(8))), 'second call uses the cache');
    }

    public function testWithoutApcuEveryCallComputes(): void
    {
        if (Cache::available()) {
            $this->markTestSkipped('APCu is available; the fallback is only used without it');
        }
        $calls = new \ArrayObject();
        $compute = function () use ($calls): int {
            $calls->append(true);
            return count($calls);
        };
        Cache::remember('x', 60, $compute);
        Cache::remember('x', 60, $compute);
        $this->assertCount(2, $calls);
    }
}
