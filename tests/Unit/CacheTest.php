<?php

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

        Cache::forget($key);
        $this->assertNotSame($first, Cache::remember($key, 60, fn () => bin2hex(random_bytes(8))), 'computed again after forget()');
    }

    public function testWithoutApcuEveryCallComputes(): void
    {
        if (Cache::available()) {
            $this->markTestSkipped('APCu is available; the fallback is only used without it');
        }
        $calls = 0;
        Cache::remember('x', 60, function () use (&$calls) { return ++$calls; });
        Cache::remember('x', 60, function () use (&$calls) { return ++$calls; });
        $this->assertSame(2, $calls);
    }
}
