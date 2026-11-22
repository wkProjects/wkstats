<?php

namespace WkStats;

/**
 * The registration form (/anmelden): empty (new self()) or the submitted input, checked without the database
 * and without asking Webkicks (fromPost); the controller then checks whether nickname, address and chat are
 * free and whether the chat exists.
 */
final class RegistrationForm
{
    /** Maximum lengths, as in the database (u_nick, u_mail) */
    public const MAX_NICK = 20;
    public const MAX_MAIL = 100;
    /** Webkicks servers */
    public const SERVERS = [1, 2, 3, 4];

    /**
     * @param ?string $chat chat name (CID) from the name or the chat's address, or null if it isn't a valid one
     * @param string $chatInput as entered, to show it again
     * @param array<string, string> $errors field => message, in form order
     */
    public function __construct(
        public readonly string $nick = '',
        public readonly int $server = self::SERVERS[0],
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

        $nick = $in('nickname');
        if (trim($nick) === '') {
            $errors['nickname'] = 'Bitte gib einen Nicknamen ein.';
        } elseif (mb_strlen($nick) > self::MAX_NICK) {
            $errors['nickname'] = 'Der Nickname darf höchstens ' . self::MAX_NICK . ' Zeichen lang sein.';
        }

        $server = $in('chatserver');
        $server = ctype_digit($server) && in_array((int)$server, self::SERVERS, true) ? (int)$server : self::SERVERS[0];
        $chatInput = trim($in('chatname'));
        $parsed = Accounts::parseChat($chatInput);
        if ($chatInput === '') {
            $errors['chatname'] = 'Bitte gib den Namen deines Chats ein.';
        } elseif ($parsed === null) {
            $errors['chatname'] = 'Das ist kein gültiger Chatname. Gib nur den Namen deines Chats ein, z. B. „meinchat“ für https://server1.webkicks.de/meinchat/.';
        } elseif ($parsed['server'] !== null && $parsed['server'] !== $server) {
            $errors['chatname'] = "Die Adresse gehört zu Server {$parsed['server']}, ausgewählt ist aber Server {$server}.";
        }

        $problem = Password::problem($in('passwort1'), $in('passwort2'));
        if ($problem !== null) {
            $errors['passwort1'] = $problem;
        }

        $email = trim($in('email'));
        if (mb_strlen($email) > self::MAX_MAIL) {
            $errors['email'] = 'Die E-Mail-Adresse darf höchstens ' . self::MAX_MAIL . ' Zeichen lang sein.';
        } elseif ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Die E-Mail-Adresse hat kein gültiges Format.';
        }

        $termsAccepted = $in('agb') === 'ack';
        if (!$termsAccepted) {
            $errors['agb'] = 'Du musst die Nutzungsbedingungen akzeptieren.';
        }

        return new self($nick, $server, $parsed['name'] ?? null, $chatInput, $email, $in('passwort1'), $termsAccepted, $errors);
    }
}
