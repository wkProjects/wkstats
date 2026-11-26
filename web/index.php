<?php

declare(strict_types=1);

// Front controller: every URL that is not a file ends up here (fallback rule in .htaccess).
// Routes are in ../config/routes.php, controllers in ../src/Controller, templates in ../templates.

use WkStats\App;
use WkStats\Http\Response;
use WkStats\Http\Router;

/** @var App $app */
$app = require __DIR__ . '/../bootstrap.php';

$router = new Router(
    static fn (string $class): object => new $class($app),
    // Routes with login: true answer visitors with the "not logged in" page instead of running the controller
    static fn (string $method): ?Response => $app->user() === null ? $app->view()->page('not_logged_in.html.twig', [], 403) : null,
);
(require __DIR__ . '/../config/routes.php')($router);

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$response = $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path) ?? $app->view()->page('error.html.twig', [
    'heading' => 'Seite nicht gefunden',
    'message' => 'Diese Seite gibt es nicht (mehr). Über die Navigation oben findest du zurück.',
], 404);
$response->send();
