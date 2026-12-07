<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WkStats\Controller\CountController;
use WkStats\Controller\EmbedController;
use WkStats\EmbedImage;
use WkStats\Http\Dispatcher;
use WkStats\Http\Response;

/**
 * The routes of config/routes.php. The embed URLs (counting script, text output, graphic) are in chats' announcements
 * and on their websites, so every form /codes shows (and the variants the old rewrite rules allowed) must keep working.
 */
final class RoutesTest extends TestCase
{
    private const string KEY = '0123456789abcdef0123456789abcdef';

    /** Dispatcher for config/routes.php whose controllers answer with the method and arguments they got. */
    private static function dispatcher(): Dispatcher
    {
        return new Dispatcher(
            Dispatcher::load(dirname(__DIR__, 2) . '/config/routes.php'),
            static fn (string $class): object => new class ($class) {
                public function __construct(private readonly string $class)
                {
                }

                /** @param array<string, string> $args */
                public function __call(string $method, array $args): Response
                {
                    ksort($args);
                    return new Response("{$this->class}::{$method} " . json_encode($args));
                }
            },
            static fn (string $method): ?Response => null,
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function embedUrls(): iterable
    {
        $key = self::KEY;
        $count = CountController::class . '::count []';
        yield 'counting script' => ['/__count.php', $count];
        foreach (['all', 'reg', 'guest'] as $mode) {
            $today = EmbedController::class . "::text {\"key\":\"$key\",\"mode\":\"$mode\",\"today\":\"today\"}";
            $total = EmbedController::class . "::text {\"key\":\"$key\",\"mode\":\"$mode\"}";
            yield "text $mode today, as on /codes" => ["/textausgabe/$key/$mode/today/", $today];
            yield "text $mode today without slash" => ["/textausgabe/$key/$mode/today", $today];
            yield "text $mode, as on /codes" => ["/textausgabe/$key/$mode", $total];
            yield "text $mode with slash" => ["/textausgabe/$key/$mode/", $total];
        }
        $upper = strtoupper($key);
        yield 'text in other case' => ["/TextAusgabe/$upper/ALL/Today/", EmbedController::class . "::text {\"key\":\"$upper\",\"mode\":\"ALL\",\"today\":\"Today\"}"];
        foreach (array_keys(EmbedImage::COLOURS) as $colour) {
            yield "graphic $colour" => ["/graphic/{$key}_$colour.png", EmbedController::class . "::graphic {\"colour\":\"$colour\",\"key\":\"$key\"}"];
        }
        yield 'graphic without colour' => ["/graphic/$key.png", EmbedController::class . "::graphic {\"key\":\"$key\"}"];
        yield 'graphic with upper-case key' => ["/graphic/{$upper}_blau.png", EmbedController::class . "::graphic {\"colour\":\"blau\",\"key\":\"$upper\"}"];
    }

    #[DataProvider('embedUrls')]
    public function testEmbedUrls(string $path, string $expected): void
    {
        $this->assertSame($expected, self::dispatcher()->dispatch('GET', $path)?->body);
        $this->assertSame($expected, self::dispatcher()->dispatch('HEAD', $path)?->body);
    }

    /** @return iterable<string, array{string}> */
    public static function unknownUrls(): iterable
    {
        $key = self::KEY;
        yield 'text with unknown mode' => ["/textausgabe/$key/allx"];
        yield 'text with extra segment' => ["/textausgabe/$key/all/whatever"];
        yield 'text with extra segment after today' => ["/textausgabe/$key/all/today/x"];
        yield 'text with invalid key' => ['/textausgabe/' . str_repeat('z', 32) . '/all'];
        yield 'text with short key' => ['/textausgabe/' . substr($key, 1) . '/all'];
        yield 'graphic without .png' => ["/graphic/{$key}_aquaXpng"];
        yield 'graphic with upper-case colour' => ["/graphic/{$key}_Blau.png"];
        yield 'graphic with extra segment' => ["/graphic/{$key}_blau.png/x"];
        yield 'graphic with invalid key' => ['/graphic/' . str_repeat('z', 32) . '_blau.png'];
        yield 'counting script in other case' => ['/__COUNT.php'];
    }

    #[DataProvider('unknownUrls')]
    public function testUnknownUrls(string $path): void
    {
        $this->assertNull(self::dispatcher()->dispatch('GET', $path));
    }

    public function testEmbedUrlsAreGetOnly(): void
    {
        $this->assertSame(405, self::dispatcher()->dispatch('POST', '/textausgabe/' . self::KEY . '/all')?->status);
    }
}
