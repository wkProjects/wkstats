<?php

declare(strict_types=1);

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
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

/*
 * All URLs of the site as Symfony routes, run by WkProjects\WebCore\Http\Dispatcher: controller methods
 * ([Controller::class, 'method'], see src/Controller) or closures. Path variables ({token}) are passed to the
 * method as named arguments, except those starting with "_". One trailing slash is ignored.
 * Routes in the "member" collection are for logged-in chats (_login): visitors get the "not logged in" page,
 * POST requests need the session's CSRF token (see web/index.php). The other forms (login box, logout,
 * password reset, registration) run without a session, so they have no token.
 */
return static function (RoutingConfigurator $routes): void {
    $redirect = static fn (string $to): Closure => static fn (string ...$params): Response => new RedirectResponse($to, 301);

    $routes->add('start', '/')->methods(['GET'])->controller([StartController::class, 'show']);
    $routes->add('news', '/news')->methods(['GET'])->controller([StartController::class, 'show']);
    $routes->add('impressum', '/impressum')->methods(['GET'])->controller([LegalController::class, 'impressum']);
    $routes->add('datenschutz', '/datenschutz')->methods(['GET'])->controller([LegalController::class, 'datenschutz']);
    $routes->add('nutzungsbedingungen', '/nutzungsbedingungen')->methods(['GET'])->controller([LegalController::class, 'nutzungsbedingungen']);
    $routes->add('mediadaten', '/mediadaten')->methods(['GET'])->controller([MediaController::class, 'show']);
    $routes->add('topliste', '/topliste')->methods(['GET'])->controller([ToplistController::class, 'show']);
    $routes->add('password', '/passwort')->methods(['GET'])->controller([PasswordController::class, 'request']);
    $routes->add('password_send', '/passwort')->methods(['POST'])->controller([PasswordController::class, 'sendLink']);
    $routes->add('password_form', '/passwort/{token}')->methods(['GET'])->controller([PasswordController::class, 'resetForm']);
    $routes->add('password_reset', '/passwort/{token}')->methods(['POST'])->controller([PasswordController::class, 'reset']);
    $routes->add('account_deleted', '/konto-geloescht')->methods(['GET'])->controller([ProfileController::class, 'deleted']);
    $routes->add('registration', '/anmelden')->methods(['GET'])->controller([RegistrationController::class, 'show']);
    $routes->add('register', '/anmelden')->methods(['POST'])->controller([RegistrationController::class, 'register']);
    $routes->add('login', '/login')->methods(['POST'])->controller([AuthController::class, 'login']);
    $routes->add('logout', '/logout')->methods(['POST'])->controller([AuthController::class, 'logout']);
    // the login form is in the sidebar of every page
    $routes->add('login_page', '/login')->methods(['GET'])->controller($redirect('/'));
    // Logout is a form (POST), so links and images on other sites can't log anyone out; old links just go home
    $routes->add('logout_link', '/logout')->methods(['GET'])->controller($redirect('/'));

    $member = $routes->collection('member_')->defaults(['_login' => true]);
    $member->add('codes', '/codes')->methods(['GET'])->controller([CodesController::class, 'show']);
    $member->add('profile', '/ucp')->methods(['GET'])->controller([ProfileController::class, 'show']);
    $member->add('profile_save', '/ucp')->methods(['POST'])->controller([ProfileController::class, 'save']);
    $member->add('stats', '/statistik')->methods(['GET'])->controller([StatsController::class, 'overview']);
    $member->add('stats_detail', '/statistik/detail')->methods(['GET'])->controller([StatsController::class, 'detail']);

    /*
     * The URLs chats embed (shown on /codes). They are in the wild and must keep matching what they always did.
     */
    // Counting script: the chats have exactly this URL in their announcements
    $routes->add('count', '/__count.php')->methods(['GET'])->controller([CountController::class, 'count']);
    // Text output: /textausgabe/<key>/<all|reg|guest>[/today], case-insensitive (also "textausgabe"), with or
    // without trailing slash; keys are 32 hexadecimal characters
    $routes->add('embed_text', '/{_textausgabe}/{key}/{mode}/{today}')
        ->methods(['GET'])
        ->controller([EmbedController::class, 'text'])
        ->requirements(['_textausgabe' => '(?i:textausgabe)', 'key' => '(?i:[0-9a-f]{32})', 'mode' => '(?i:all|reg|guest)', 'today' => '(?i:today)'])
        ->defaults(['today' => '']);
    // Graphic: /graphic/<key>[_<colour>].png
    $routes->add('embed_graphic', '/graphic/{key}.png')
        ->methods(['GET'])
        ->controller([EmbedController::class, 'graphic'])
        ->requirements(['key' => '[0-9a-fA-F]{32}']);
    $routes->add('embed_graphic_colour', '/graphic/{key}_{colour}.png')
        ->methods(['GET'])
        ->controller([EmbedController::class, 'graphic'])
        ->requirements(['key' => '[0-9a-fA-F]{32}', 'colour' => '[a-z]+']);
};
