<?php

declare(strict_types=1);

namespace WkStats;

use Closure;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Renders the Twig templates in templates/. HTML is escaped automatically; templates receive prepared
 * data and never query the database. Every page extends layout.html.twig, which gets its data from Layout.
 */
final class View
{
    private readonly Environment $twig;

    /**
     * @param string                                               $siteUrl public address without trailing slash (Url::site()), '' if not configured
     * @param Closure(string, array<string, string|int>): string $path    path of a named route (App::path())
     */
    public function __construct(private readonly string $templateDir, private readonly Layout $layout, string $siteUrl, Closure $path)
    {
        $this->twig = new Environment(new FilesystemLoader($templateDir), [
            'cache' => sys_get_temp_dir() . '/wkstats-twig',
            'auto_reload' => true,          // recompile when a template changed (a stat per template)
            'strict_variables' => true,     // a typo in a variable name is an error, not empty output
            'autoescape' => 'html',
        ]);
        // Absolute address for links that leave the site (embed codes on /codes)
        $this->twig->addGlobal('site_url', $siteUrl);
        $this->twig->addFilter(new TwigFilter('date_de', [Format::class, 'longDate']));
        $this->twig->addFunction(new TwigFunction('asset', $this->asset(...)));
        // Links to pages of the site by route name (config/routes.php): {{ path('password_form', {token: token}) }}
        $this->twig->addFunction(new TwigFunction('path', static fn (string $route, array $params = []): string => $path($route, $params)));
    }

    /** @param array<string, mixed> $vars */
    public function page(string $template, array $vars = [], int $status = 200): Response
    {
        return new Response($this->twig->render($template, $vars + ['layout' => $this->layout->data()]), $status);
    }

    /**
     * URL of a file in web/ with a version from its content: {{ asset('style/site.css') }} gives
     * "/style/site.css?v=1a2b3c4d". A changed file gets a new URL, so browsers don't keep using an old copy.
     */
    public function asset(string $path): string
    {
        $path = ltrim($path, '/');
        // The document root: web/ here, /var/www/html in the Docker image
        $root = ($_SERVER['DOCUMENT_ROOT'] ?? '') !== '' ? $_SERVER['DOCUMENT_ROOT'] : dirname($this->templateDir) . '/web';
        $hash = @hash_file('crc32b', rtrim((string) $root, '/') . '/' . $path);
        return '/' . $path . ($hash === false ? '' : "?v=$hash");
    }
}
