<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Embed;

final class EmbedKeyTest extends TestCase
{
    public function testKeysAreRandomHexStrings(): void
    {
        $first = Embed::key();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $first);
        $this->assertNotSame($first, Embed::key());
    }
}
