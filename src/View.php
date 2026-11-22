<?php

namespace WkStats;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use WkStats\Http\Response;

/**
 * Renders Twig templates from templates/. HTML is escaped automatically; templates receive prepared
 * data and never query the database. Every page template extends layout.html.twig, which gets its
 * data (navigation, login box) from Layout.
 */
final class View
{
    private static ?Environment $twig = null;

    public static function twig(): Environment
    {
        if (self::$twig === null) {
            self::$twig = new Environment(new FilesystemLoader(dirname(__DIR__) . '/templates'), [
                'cache' => sys_get_temp_dir() . '/wkstats-twig',
                'auto_reload' => true,          // recompile when a template changed (a stat per template)
                'strict_variables' => true,     // a typo in a variable name is an error, not empty output
                'autoescape' => 'html',
            ]);
            // Absolute address for links that leave the site (embed codes on /codes); "/" if not configured
            self::$twig->addGlobal('site_url', Url::site() ?? '/');
            self::$twig->addFilter(new TwigFilter('date_de', [Format::class, 'longDate']));
            self::$twig->addFunction(new TwigFunction('asset', [self::class, 'asset']));
        }
        return self::$twig;
    }

    /**
     * URL of a file in web/ with a version from its content: {{ asset('style/site.css') }} gives
     * "/style/site.css?v=1a2b3c4d". A changed file gets a new URL, so browsers don't keep using an old copy.
     */
    public static function asset(string $path): string
    {
        $path = ltrim($path, '/');
        // The document root: web/ here, /var/www/html in the Docker image
        $root = ($_SERVER['DOCUMENT_ROOT'] ?? '') !== '' ? $_SERVER['DOCUMENT_ROOT'] : dirname(__DIR__) . '/web';
        $hash = @hash_file('crc32b', rtrim($root, '/') . '/' . $path);
        return '/' . $path . ($hash === false ? '' : "?v=$hash");
    }

    /** @param array<string, mixed> $vars */
    public static function page(string $template, array $vars = [], int $status = 200): Response
    {
        return new Response(self::twig()->render($template, $vars + ['layout' => Layout::data()]), $status);
    }
}
