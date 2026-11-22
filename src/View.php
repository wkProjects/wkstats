<?php

namespace WkStats;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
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
            self::$twig->addGlobal('base_url', URL);
            self::$twig->addFilter(new TwigFilter('date_de', [Format::class, 'longDate']));
        }
        return self::$twig;
    }

    /** @param array<string, mixed> $vars */
    public static function page(string $template, array $vars = [], int $status = 200): Response
    {
        return new Response(self::twig()->render($template, $vars + ['layout' => Layout::data()]), $status);
    }
}
