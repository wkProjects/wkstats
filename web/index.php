<?php

declare(strict_types=1);

// Front controller: every URL that is not a file ends up here (fallback rule in .htaccess).
// Routes are in ../config/routes.php, controllers in ../src/Controller, templates in ../templates.

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WkProjects\WebCore\Http\Dispatcher;
use WkProjects\WebCore\Session;
use WkStats\App;

/** @var App $app */
$app = require __DIR__ . '/../bootstrap.php';

$request = Request::createFromGlobals();
$app->useSession(Session::fromRequest($request, $app->db));

$dispatcher = new Dispatcher(
    $app->routes(),
    static fn (string $class): object => new $class($app, $request),
    // Routes of logged-in chats (_login): forms need the session's CSRF token, visitors get the "not logged in" page
    static fn (string $method): ?Response => match (true) {
        $method === 'POST' && !$app->session()->isValidCsrfToken($request->request->all()['token'] ?? null) => $app->view()->page('error.html.twig', [
            'heading' => 'Ungültige Anfrage',
            'message' => 'Die Anfrage konnte nicht überprüft werden, eventuell ist deine Sitzung abgelaufen. Bitte lade die Seite neu und versuche es erneut.',
        ], 403),
        $app->user() === null => $app->view()->page('not_logged_in.html.twig', [], 403),
        $app->chat() === null => $app->view()->page('error.html.twig', [
            'heading' => 'Kein Chat',
            'message' => 'Deinem Konto ist kein Chat zugeordnet. Bitte wende dich an den Support.',
        ], 403),
        default => null,
    },
);

// The real method: getMethod() would also follow an X-HTTP-Method-Override header
$path = (string) parse_url($request->getRequestUri(), PHP_URL_PATH);
$response = $dispatcher->dispatch($request->getRealMethod(), $path) ?? $app->view()->page('error.html.twig', [
    'heading' => 'Seite nicht gefunden',
    'message' => 'Diese Seite gibt es nicht (mehr). Über die Navigation oben findest du zurück.',
], 404);
// Responses of a request with a session (login, counting) are personal: no cache may keep them. PHP's
// session.cache_limiter did this before; Symfony's session storage turns that off.
if (session_status() === PHP_SESSION_ACTIVE) {
    $response->headers->set('Cache-Control', 'no-store, private');
}
if ($response->headers->has('Content-Security-Policy')) {
    header_remove('Content-Security-Policy');
}
$response->prepare($request)->send();
