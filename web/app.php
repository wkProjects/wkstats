<?php
// Front controller: every URL that is not a file ends up here (fallback rule in .htaccess).

use WkStats\Controller\AuthController;
use WkStats\Controller\CodesController;
use WkStats\Controller\CountController;
use WkStats\Controller\EmbedController;
use WkStats\Controller\PasswordController;
use WkStats\Controller\ProfileController;
use WkStats\Controller\RegistrationController;
use WkStats\Controller\StartController;
use WkStats\Controller\StatsController;
use WkStats\Format;
use WkStats\Http\Router;
use WkStats\Layout;
use WkStats\MediaStats;
use WkStats\Toplist;
use WkStats\View;

require_once __DIR__ . '/../bootstrap.php';

// Routes with login: true answer visitors with the "not logged in" page instead of running the controller
$router = (new Router(fn () => Layout::user() === null ? View::page('not_logged_in.html.twig', [], 403) : null))
    ->get('/', StartController::show(...))
    ->get('/news', StartController::show(...))
    ->get('/impressum', fn () => View::page('legal/impressum.html.twig'))
    ->get('/datenschutz', fn () => View::page('legal/datenschutz.html.twig'))
    ->get('/nutzungsbedingungen', fn () => View::page('legal/nutzungsbedingungen.html.twig'))
    ->get('/mediadaten', fn () => View::page('media/show.html.twig', [
        'age' => Format::existTime(MediaStats::age()),
        'columns' => MediaStats::columns(),
        'registeredEver' => MediaStats::registeredEver(),
        'chart' => MediaStats::chart(),
    ]))
    ->get('/topliste', fn () => View::page('toplist.html.twig', ['entries' => Toplist::top(), 'days' => Toplist::DAYS]))
    ->get('/passwort', PasswordController::request(...))
    ->post('/passwort', PasswordController::sendLink(...))
    ->get('/passwort/{token}', PasswordController::resetForm(...))
    ->post('/passwort/{token}', PasswordController::reset(...))
    ->get('/codes', CodesController::show(...), login: true)
    ->get('/ucp', ProfileController::show(...), login: true)
    ->post('/ucp', ProfileController::save(...), login: true)
    ->get('/konto-geloescht', ProfileController::deleted(...))
    ->get('/statistik', StatsController::overview(...), login: true)
    ->get('/statistik/detail', StatsController::detail(...), login: true)
    ->get('/anmelden', RegistrationController::show(...))
    ->post('/anmelden', RegistrationController::register(...))
    ->post('/login', AuthController::login(...))
    ->post('/logout', AuthController::logout(...))
    // Counting script: the chats have exactly this URL in their announcements
    ->get('/__count.php', CountController::count(...))
    // Embeds: exactly what the old rewrite rules accepted, because the URLs are in the chats' announcements.
    // Text: any case, "/today" right after the mode, anything after that ignored (".../all/today/", ".../ALL").
    ->getMatching('#^/textausgabe/(?<key>[0-9a-z]{32})/(?<mode>all|reg|guest)(?<today>/today)?#i', EmbedController::text(...))
    // Graphic: case-sensitive, nothing after ".png" (the old rule in graphic/.htaccess)
    ->getMatching('#^/graphic/(?<key>[0-9a-zA-Z]{32})(?:_(?<colour>[a-z]+))?.png$#D', EmbedController::graphic(...))
    ->redirect('/login', '/')       // the login form is in the sidebar of every page
    // Logout is a form (POST), so links and images on other sites can't log anyone out; old links just go home
    ->redirect('/logout', '/');

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$response = $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path) ?? View::page('error.html.twig', [
    'heading' => 'Seite nicht gefunden',
    'message' => 'Diese Seite gibt es nicht (mehr). Über die Navigation oben findest du zurück.',
], 404);
$response->send();
