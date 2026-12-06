<?php

declare(strict_types=1);

namespace WkStats;

use RuntimeException;

/**
 * A query failed because it would have stored a value twice in a unique key (MariaDB error 1062). Thrown by
 * Database::query(), so a form can show the field's message instead of failing: two requests can both pass
 * the check whether a value is taken before either stores it, and then only the key stops the second one.
 */
final class DuplicateKeyException extends RuntimeException
{
    /** MariaDB's error number for a duplicate entry */
    public const ERROR = 1062;

    /** @param string $key name of the unique key, e.g. "nick" */
    public function __construct(string $message, public readonly string $key)
    {
        parent::__construct($message);
    }
}
