<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\EmbedImage;

final class EmbedImageTest extends TestCase
{
    public function testEveryColourRenders(): void
    {
        $chat = ['name' => 'Testchat', 'since' => 0, 'counts' => ['total' => ['all' => 5, 'regs' => 4], 'today' => ['all' => 3, 'regs' => 2]]];
        foreach (array_keys(EmbedImage::COLOURS) as $colour) {
            $image = imagecreatefromstring(EmbedImage::render($chat, $colour));
            $this->assertNotFalse($image, $colour);
            $this->assertSame(250, imagesx($image), $colour);
        }
    }
}
