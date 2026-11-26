<?php

declare(strict_types=1);

namespace WkStats\Tests\Support;

final class Response
{
    /** @param array<string, list<string>> $headers lower-case names */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
    ) {
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)][0] ?? null;
    }
}
