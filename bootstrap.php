<?php
// Loaded first by every page and cron script: autoloader, configuration, security headers, time zone.
// Lives outside the web root on purpose; classes are in src/ (namespace WkStats, PSR-4 via Composer).

use Symfony\Component\Dotenv\Dotenv;
use WkStats\Url;

require_once __DIR__ . '/vendor/autoload.php';

// Local configuration (.env.example). Variables the environment already has win (container, test server);
// the Docker image has no .env and gets everything from the environment.
if (is_file(__DIR__ . '/.env')) {
    (new Dotenv())->load(__DIR__ . '/.env');
}

// Stack traces in logs must not contain function arguments (query parameters, passwords)
ini_set('zend.exception_ignore_args', '1');

// Last line of defence: log every uncaught error, show visitors a generic page instead of details
set_exception_handler(function (Throwable $e): void {
    error_log("Uncaught " . $e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Fehler: " . $e->getMessage() . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    // The comment marks this page for the tests (tests/Support/WebTestCase.php)
    echo "<!-- uncaught-error --><p><strong>Es ist ein Fehler aufgetreten.</strong> Bitte versuche es später noch einmal.</p>";
});

header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src * data:; object-src 'none'; frame-ancestors https://*.webkicks.de; form-action 'self'; base-uri 'self'; manifest-src 'self'");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer");
// German time for date(), mktime() and day boundaries (Clock). Set here because PHP ignores the TZ
// environment variable, and the runtime image's php.ini sets date.timezone = UTC.
date_default_timezone_set('Europe/Berlin');
setlocale(LC_TIME, 'de_DE.utf8');

// Public address from the environment (COOLIFY_URL / DDEV_PRIMARY_URL, see Url::site()), never from request
// headers like Host or X-Forwarded-*: those can be forged and would end up in links.
if (Url::site() === null && PHP_SAPI !== 'cli') {
    error_log("Neither COOLIFY_URL nor DDEV_PRIMARY_URL is set; absolute links (e.g. embed codes) fall back to '/' and will be wrong");
}
