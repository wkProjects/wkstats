<?php

declare(strict_types=1);

namespace WkStats;

use WkProjects\WebCore\Mail;
use WkProjects\WebCore\Password;
use WkProjects\WebCore\Users;
use wkprojects\wkapi\ChatAddress;

/**
 * The registration form (/anmelden): empty (new self()) or the submitted input, checked without the database
 * and without asking Webkicks (fromPost); the controller then checks whether nickname, address and chat are
 * free and whether the chat exists.
 */
final class RegistrationForm
{
    /**
     * @param ?string $chat chat name (CID) from the name or the chat's address, or null if it isn't a valid one
     * @param string $chatInput as entered, to show it again
     * @param array<string, string> $errors field => message, in form order
     */
    public function __construct(
        public readonly string $nick = '',
        public readonly int $server = Webkicks::SERVERS[0],
        public readonly ?string $chat = null,
        public readonly string $chatInput = '',
        public readonly string $email = '',
        public readonly string $password = '',
        public readonly bool $termsAccepted = false,
        public readonly array $errors = [],
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post): self
    {
        $in = fn (string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';
        $errors = [];

        $nick = Users::normalizeNick($in('nickname'));
        $problem = Users::nickProblem($nick);
        if ($problem === 'empty') {
            $errors['nickname'] = 'Bitte gib einen Nicknamen ein.';
        } elseif ($problem === 'too_long') {
            $errors['nickname'] = 'Der Nickname darf höchstens ' . Users::MAX_NICK . ' Zeichen lang sein.';
        }

        $server = $in('chatserver');
        $server = ctype_digit($server) && in_array((int)$server, Webkicks::SERVERS, true) ? (int)$server : Webkicks::SERVERS[0];
        $chatInput = trim($in('chatname'));
        $address = ChatAddress::parse($chatInput);
        if ($chatInput === '') {
            $errors['chatname'] = 'Bitte gib den Namen deines Chats ein.';
        } elseif ($address === null) {
            $errors['chatname'] = 'Das ist kein gültiger Chatname. Gib nur den Namen deines Chats ein, z. B. „meinchat“ für https://server1.webkicks.de/meinchat/.';
        } elseif ($address->server !== null && $address->server !== $server) {
            $errors['chatname'] = "Die Adresse gehört zu Server {$address->server}, ausgewählt ist aber Server {$server}.";
        }

        $problem = Password::problem($in('passwort1'), $in('passwort2'));
        if ($problem !== null) {
            $errors['passwort1'] = $problem;
        }

        $email = trim($in('email'));
        $problem = Mail::problem($email);
        if ($problem !== null) {
            $errors['email'] = $problem;
        }

        $termsAccepted = $in('agb') === 'ack';
        if (!$termsAccepted) {
            $errors['agb'] = 'Du musst die Nutzungsbedingungen akzeptieren.';
        }

        return new self($nick, $server, $address?->name, $chatInput, $email, $in('passwort1'), $termsAccepted, $errors);
    }
}
