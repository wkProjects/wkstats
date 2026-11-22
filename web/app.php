<?php
// Front controller: every URL that is not a file and not handled by an old rewrite rule in .htaccess ends up here.
// Pages move here one at a time (route + controller in src/Controller + template in templates/).

use WkStats\Controller\AuthController;
use WkStats\Controller\CodesController;
use WkStats\Controller\CountController;
use WkStats\Controller\EmbedController;
use WkStats\Controller\ErrorController;
use WkStats\Controller\LegalController;
use WkStats\Controller\MediaController;
use WkStats\Controller\PasswordController;
use WkStats\Controller\ProfileController;
use WkStats\Controller\RegistrationController;
use WkStats\Controller\StartController;
use WkStats\Controller\StatsController;
use WkStats\Controller\ToplistController;
use WkStats\Http\Router;
use WkStats\Layout;

require_once __DIR__ . '/../bootstrap.php';

// Routes with login: true answer visitors with the "not logged in" page instead of running the controller
$router = (new Router(fn () => Layout::user() === null ? (new ErrorController())->notLoggedIn() : null))
    ->get('/', [StartController::class, 'show'])
    ->get('/news', [StartController::class, 'show'])
    ->redirect('/index.php', '/')
    ->get('/impressum', [LegalController::class, 'impressum'])
    ->redirect('/impressum.php', '/impressum')
    ->get('/datenschutz', [LegalController::class, 'datenschutz'])
    ->redirect('/datenschutz.php', '/datenschutz')
    ->get('/nutzungsbedingungen', [LegalController::class, 'nutzungsbedingungen'])
    ->redirect('/nutzungsbedingungen.php', '/nutzungsbedingungen')
    ->get('/mediadaten', [MediaController::class, 'show'])
    ->redirect('/mediadaten.php', '/mediadaten')
    ->get('/topliste', [ToplistController::class, 'show'])
    ->redirect('/toplist.php', '/topliste')
    ->get('/passwort', [PasswordController::class, 'request'])
    ->post('/passwort', [PasswordController::class, 'sendLink'])
    ->get('/passwort/{token}', [PasswordController::class, 'resetForm'])
    ->post('/passwort/{token}', [PasswordController::class, 'reset'])
    ->redirect('/passwort.php', '/passwort')
    ->get('/codes', [CodesController::class, 'show'], login: true)
    ->redirect('/codes.php', '/codes')
    ->get('/ucp', [ProfileController::class, 'show'], login: true)
    ->post('/ucp', [ProfileController::class, 'save'], login: true)
    ->redirect('/ucp.php', '/ucp')
    ->get('/konto-geloescht', [ProfileController::class, 'deleted'])
    ->get('/statistik', [StatsController::class, 'overview'], login: true)
    ->redirect('/stats.php', '/statistik')
    ->get('/statistik/detail', [StatsController::class, 'detail'], login: true)
    ->redirect('/stats_special.php', '/statistik/detail')
    ->get('/anmelden', [RegistrationController::class, 'show'])
    ->post('/anmelden', [RegistrationController::class, 'register'])
    ->redirect('/anmelden.php', '/anmelden')
    ->post('/login', [AuthController::class, 'login'])
    ->redirect('/login', '/')          // the login form is in the sidebar of every page
    ->get('/logout', [AuthController::class, 'logout'])
    // Counting script: the chats have exactly this URL in their announcements
    ->get('/__count.php', [CountController::class, 'count'])
    // Embeds: exactly what the old rewrite rules accepted, because the URLs are in the chats' announcements.
    // Text: any case, "/today" right after the mode, anything after that ignored (".../all/today/", ".../ALL").
    ->getMatching('#^/textausgabe/(?<key>[0-9a-z]{32})/(?<mode>all|reg|guest)(?<today>/today)?#i', [EmbedController::class, 'text'])
    // Graphic: case-sensitive, nothing after ".png" (the old rule in graphic/.htaccess)
    ->getMatching('#^/graphic/(?<key>[0-9a-zA-Z]{32})(?:_(?<colour>[a-z]+))?.png$#D', [EmbedController::class, 'graphic']);

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$response = $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path) ?? (new ErrorController())->notFound();
$response->send();
