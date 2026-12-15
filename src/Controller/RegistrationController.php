<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkProjects\WebCore\DuplicateKeyException;
use WkProjects\WebCore\Mail;
use WkProjects\WebCore\Password;
use WkProjects\WebCore\Users;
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
        $users = $this->app->users();
        // Database checks only for fields that are otherwise fine; Webkicks only when everything else is
        if (!isset($errors['nickname']) && $users->nickExists($form->nick)) {
            $errors['nickname'] = Accounts::TAKEN['nick'];
        }
        if (!isset($errors['email']) && $users->mailInUse($form->email)) {
            $errors['email'] = Accounts::TAKEN['mail'];
        }
        if (!isset($errors['chatname']) && $form->chat !== null && $this->app->accounts->chatExists($form->server, $form->chat)) {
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
            $db = $this->app->db;
            $userId = $db->transaction(static function () use ($db, $users, $form): int {
                $userId = $users->create($form->nick, $form->password, $form->email);
                $db->query(
                    'INSERT INTO chats (server, chat, master_id, counting_since, embed_key) VALUES (?, ?, ?, ?, ?)',
                    [$form->server, $form->chat, $userId, now()->getTimestamp(), Embed::key()],
                );
                $chatId = $db->insertId();
                $db->query('INSERT INTO user_chats (user_id, chat_id) VALUES (?, ?)', [$userId, $chatId]);
                return $userId;
            });
        } catch (DuplicateKeyException $e) {
            // Taken by a registration that was faster, after the checks above
            $field = self::FIELDS[$e->key] ?? throw $e;
            return $this->form($form, [$field => Accounts::TAKEN[$e->key]], 422);
        }
        $this->app->session()->login($userId, 0, ['last_news' => 0]);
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
            'maxNick' => Users::MAX_NICK,
            'maxMail' => Mail::MAX_LENGTH,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
