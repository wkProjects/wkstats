<?php
// Loaded first by every page and cron script: autoloader, configuration, security headers, constants.
// Lives outside the web root on purpose; classes are in src/ (namespace WkStats, PSR-4 via Composer).

use WkStats\Url;

require_once __DIR__ . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();

header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src * data:; object-src 'none'; frame-ancestors https://*.webkicks.de; form-action 'self'; base-uri 'self'; manifest-src 'self'");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
setlocale(LC_TIME, 'de_DE.utf8');

// Public address from the environment (COOLIFY_URL / DDEV_PRIMARY_URL, see Url::site()), never from request
// headers like Host or X-Forwarded-*: those can be forged and would end up in <base href>, redirects and links.
if (Url::site() === null && PHP_SAPI !== 'cli') {
    error_log("Neither COOLIFY_URL nor DDEV_PRIMARY_URL is set; URL falls back to '/' and absolute links (e.g. embed codes) will be wrong");
}
define("URL", Url::site() ?? "/");
