<?php

namespace WkStats\Controller;

use WkStats\Accounts;
use WkStats\Auth;
use WkStats\Database;
use WkStats\Embed;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\Password;
use WkStats\RegistrationForm;
use WkStats\View;
use WkStats\Webkicks;

/**
 * /anmelden: create an account for a Webkicks chat. Errors show the form again with the entered values (422).
 * After registering, the new account is logged in and lands on the start page, where the welcome notice
 * points to the counting script.
 */
final class RegistrationController
{
    public function show(): Response
    {
        return $this->alreadyLoggedIn() ?? $this->page(null, []);
    }

    public function register(): Response
    {
        if ($response = $this->alreadyLoggedIn()) {
            return $response;
        }
        $form = new RegistrationForm($_POST);
        $errors = $form->errors;
        // Database checks only for fields that are otherwise fine; Webkicks only when everything else is
        if (!isset($errors['nickname']) && Accounts::nickExists($form->nick)) {
            $errors['nickname'] = 'Der Nickname ist bereits vergeben.';
        }
        if (!isset($errors['email']) && Accounts::mailInUse($form->email)) {
            $errors['email'] = 'Diese E-Mail-Adresse wird bereits verwendet.';
        }
        if (!isset($errors['chatname']) && $form->chat !== null && Accounts::chatExists($form->server, $form->chat)) {
            $errors['chatname'] = 'Für diesen Chat gibt es schon einen Account.';
        }
        if ($errors === [] && $form->chat !== null) {
            $problem = match (Webkicks::chatState($form->server, $form->chat)) {
                'ok' => null,
                'missing' => 'Diesen Chat gibt es bei Webkicks nicht. Achte auf Groß- und Kleinschreibung.',
                'locked' => 'Dieser Chat ist bei Webkicks gesperrt.',
                'unknown' => 'Webkicks antwortet gerade nicht. Bitte versuch es später noch einmal.',
            };
            if ($problem !== null) {
                $errors['chatname'] = $problem;
            }
        }
        if ($errors !== [] || $form->chat === null) {
            return $this->page($form, $errors, 422);
        }

        $account = Database::transaction(function () use ($form): array {
            Database::query(
                "INSERT INTO `userData` (`u_server`,`u_chat`,`u_pass`,`u_mail`,`u_time`,`u_nick`,`u_desc`,`u_embed_key`) VALUES (?,?,?,?,?,?,'',?)",
                [$form->server, $form->chat, Password::hash($form->password), $form->email, time(), $form->nick, Embed::key($form->nick, $form->server, $form->chat)],
            );
            $id = (int)Database::connection()->lastInsertId();
            Database::query("UPDATE `stats` SET `s_chats`=s_chats+1 WHERE `s_server`=?", [$form->server]);
            return ['u_id' => $id, 'u_nick' => $form->nick, 'u_server' => $form->server, 'u_chat' => $form->chat, 'u_lastnews' => 0];
        });
        Auth::start($account);
        return Response::redirect('/', 303);
    }

    private function alreadyLoggedIn(): ?Response
    {
        if (Layout::user() === null) {
            return null;
        }
        return View::page('error.html.twig', ['heading' => 'Fehler!', 'message' => 'Du bist schon eingeloggt!']);
    }

    /** @param array<string, string> $errors */
    private function page(?RegistrationForm $form, array $errors, int $status = 200): Response
    {
        return View::page('registration.html.twig', [
            'values' => [
                'nickname' => $form === null ? '' : $form->nick,
                'server' => $form === null ? RegistrationForm::SERVERS[0] : $form->server,
                'chatname' => $form === null ? '' : $form->chatInput,
                'email' => $form === null ? '' : $form->email,
                'agb' => $form !== null && $form->termsAccepted,
            ],
            'errors' => $errors,
            'servers' => RegistrationForm::SERVERS,
            'maxNick' => RegistrationForm::MAX_NICK,
            'maxMail' => RegistrationForm::MAX_MAIL,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
