<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkProjects\WebCore\DuplicateKeyException;
use WkProjects\WebCore\Mail;
use WkProjects\WebCore\Password;
use WkStats\Accounts;
use WkStats\Embed;
use WkStats\RegistrationForm;
use WkStats\Webkicks;

use function Symfony\Component\Clock\now;

/**
 * /anmelden: create an account for a Webkicks chat. Errors show the form again with the entered values (422).
 * After registering, the new account is logged in and lands on the start page, where the welcome notice
 * points to the counting script.
 */
final class RegistrationController extends Controller
{
    /** The form field of each unique key in Accounts::TAKEN */
    private const FIELDS = ['nick' => 'nickname', 'mail' => 'email', 'chat' => 'chatname'];

    public function show(): Response
    {
        return $this->alreadyLoggedIn() ?? $this->form(new RegistrationForm());
    }

    public function register(): Response
    {
        if ($response = $this->alreadyLoggedIn()) {
            return $response;
        }
        $form = RegistrationForm::fromPost($this->request->request->all());
        $errors = $form->errors;
        $accounts = $this->app->accounts;
        // Database checks only for fields that are otherwise fine; Webkicks only when everything else is
        if (!isset($errors['nickname']) && $accounts->nickExists($form->nick)) {
            $errors['nickname'] = Accounts::TAKEN['nick'];
        }
        if (!isset($errors['email']) && $accounts->mailInUse($form->email)) {
            $errors['email'] = Accounts::TAKEN['mail'];
        }
        if (!isset($errors['chatname']) && $form->chat !== null && $accounts->chatExists($form->server, $form->chat)) {
            $errors['chatname'] = Accounts::TAKEN['chat'];
        }
        if ($errors === [] && $form->chat !== null) {
            $problem = match (Webkicks::chatState($form->server, $form->chat)) {
                'ok' => null,
                'missing' => 'Diesen Chat gibt es bei Webkicks nicht.',
                'locked' => 'Dieser Chat ist bei Webkicks gesperrt.',
                'unknown' => 'Webkicks antwortet gerade nicht. Bitte versuch es später noch einmal.',
            };
            if ($problem !== null) {
                $errors['chatname'] = $problem;
            }
        }
        if ($errors !== [] || $form->chat === null) {
            return $this->form($form, $errors, 422);
        }

        try {
            $this->app->db->query(
                "INSERT INTO `userData` (`u_server`,`u_chat`,`u_pass`,`u_mail`,`u_time`,`u_nick`,`u_embed_key`,`u_last_login`) VALUES (?,?,?,?,?,?,?,CURRENT_TIMESTAMP)",
                [$form->server, $form->chat, Password::hash($form->password), $form->email, now()->getTimestamp(), $form->nick, Embed::key()],
            );
        } catch (DuplicateKeyException $e) {
            // Taken by a registration that was faster, after the checks above
            $field = self::FIELDS[$e->key] ?? throw $e;
            return $this->form($form, [$field => Accounts::TAKEN[$e->key]], 422);
        }
        $this->app->session()->login($this->app->db->insertId(), ['u_lastnews' => 0]);
        return $this->redirectToRoute('start', status: 303);
    }

    private function alreadyLoggedIn(): ?Response
    {
        if ($this->app->user() === null) {
            return null;
        }
        return $this->page('error.html.twig', ['heading' => 'Fehler!', 'message' => 'Du bist schon eingeloggt!']);
    }

    /** @param array<string, string> $errors */
    private function form(RegistrationForm $form, array $errors = [], int $status = 200): Response
    {
        return $this->page('registration.html.twig', [
            'form' => $form,
            'errors' => $errors,
            'servers' => Webkicks::SERVERS,
            'maxNick' => RegistrationForm::MAX_NICK,
            'maxMail' => Mail::MAX_LENGTH,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
