<?php

namespace WkStats;

final class Password
{
    /** Applies whenever a password is set (registration, profile page, reset); existing shorter passwords still work for login. */
    public const MIN_LENGTH = 8;

    public const ARGON_PARAMS = [
        "memory_cost" => 16384,
        "time_cost" => 6,
        "threads" => 4,
    ];

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, self::ARGON_PARAMS);
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, self::ARGON_PARAMS);
    }
}
