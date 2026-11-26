<?php

declare(strict_types=1);

use WkStats\Controller\AuthController;
use WkStats\Controller\CodesController;
use WkStats\Controller\CountController;
use WkStats\Controller\EmbedController;
use WkStats\Controller\LegalController;
use WkStats\Controller\MediaController;
use WkStats\Controller\PasswordController;
use WkStats\Controller\ProfileController;
use WkStats\Controller\RegistrationController;
use WkStats\Controller\StartController;
use WkStats\Controller\StatsController;
use WkStats\Controller\ToplistController;
use WkStats\Http\Router;

/*
 * All URLs of the site: controller methods ([Controller::class, 'method'], see src/Controller).
 * Placeholders ({token}) and named groups of getMatching() are passed to the method as named arguments.
 * Routes with login: true are for logged-in chats: visitors get the "not logged in" page, POST requests need
 * the session's CSRF token (see web/index.php). The other forms (login box, logout, password reset,
 * registration) run without a session, so they have no token.
 */
return static function (Router $router): void {
    $router
        ->get('/', [StartController::class, 'show'])
        ->get('/news', [StartController::class, 'show'])
        ->get('/impressum', [LegalController::class, 'impressum'])
        ->get('/datenschutz', [LegalController::class, 'datenschutz'])
        ->get('/nutzungsbedingungen', [LegalController::class, 'nutzungsbedingungen'])
        ->get('/mediadaten', [MediaController::class, 'show'])
        ->get('/topliste', [ToplistController::class, 'show'])
        ->get('/passwort', [PasswordController::class, 'request'])
        ->post('/passwort', [PasswordController::class, 'sendLink'])
        ->get('/passwort/{token}', [PasswordController::class, 'resetForm'])
        ->post('/passwort/{token}', [PasswordController::class, 'reset'])
        ->get('/codes', [CodesController::class, 'show'], login: true)
        ->get('/ucp', [ProfileController::class, 'show'], login: true)
        ->post('/ucp', [ProfileController::class, 'save'], login: true)
        ->get('/konto-geloescht', [ProfileController::class, 'deleted'])
        ->get('/statistik', [StatsController::class, 'overview'], login: true)
        ->get('/statistik/detail', [StatsController::class, 'detail'], login: true)
        ->get('/anmelden', [RegistrationController::class, 'show'])
        ->post('/anmelden', [RegistrationController::class, 'register'])
        ->post('/login', [AuthController::class, 'login'])
        ->post('/logout', [AuthController::class, 'logout'])
        // Counting script: the chats have exactly this URL in their announcements
        ->get('/__count.php', [CountController::class, 'count'])
        // Embeds: exactly what the old rewrite rules accepted, because the URLs are in the chats' announcements.
        // Text: any case, "/today" right after the mode, anything after that ignored (".../all/today/", ".../ALL").
        ->getMatching('#^/textausgabe/(?<key>[0-9a-z]{32})/(?<mode>all|reg|guest)(?<today>/today)?#i', [EmbedController::class, 'text'])
        // Graphic: case-sensitive, nothing after ".png" (the old rule in graphic/.htaccess)
        ->getMatching('#^/graphic/(?<key>[0-9a-zA-Z]{32})(?:_(?<colour>[a-z]+))?.png$#D', [EmbedController::class, 'graphic'])
        ->redirect('/login', '/')       // the login form is in the sidebar of every page
        // Logout is a form (POST), so links and images on other sites can't log anyone out; old links just go home
        ->redirect('/logout', '/');
};
