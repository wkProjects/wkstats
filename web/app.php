<?php
// Front controller: every URL that is not a file and not handled by an old rewrite rule in .htaccess ends up here.
// Pages move here one at a time (route + controller in src/Controller + template in templates/).

use WkStats\Controller\ErrorController;
use WkStats\Controller\LegalController;
use WkStats\Controller\MediaController;
use WkStats\Controller\StartController;
use WkStats\Controller\ToplistController;
use WkStats\Http\Router;

require_once __DIR__ . '/../bootstrap.php';

$router = (new Router())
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
    ->redirect('/toplist.php', '/topliste');

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$response = $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path) ?? (new ErrorController())->notFound();
$response->send();
