<?php

namespace WkStats;

/**
 * Short-lived cache in APCu (shared memory of the web server). Without APCu, e.g. on the command line
 * where it is off by default, values are simply computed every time.
 */
final class Cache
{
    private const PREFIX = 'wkstats:';

    /**
     * The cached value for $key, or the result of $compute (stored for $ttl seconds).
     *
     * @template T
     * @param callable(): T $compute
     * @return T
     */
    public static function remember(string $key, int $ttl, callable $compute): mixed
    {
        if (!self::available()) {
            return $compute();
        }
        $value = apcu_fetch(self::PREFIX . $key, $found);
        if ($found) {
            return $value;
        }
        $value = $compute();
        apcu_store(self::PREFIX . $key, $value, $ttl);
        return $value;
    }

    public static function forget(string $key): void
    {
        if (self::available()) {
            apcu_delete(self::PREFIX . $key);
        }
    }

    public static function available(): bool
    {
        return function_exists('apcu_enabled') && apcu_enabled();
    }
}
