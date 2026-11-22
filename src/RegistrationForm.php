<?php

namespace WkStats;

/**
 * Input of the registration (/anmelden), checked without the database and without asking Webkicks; the
 * controller then checks whether nickname, address and chat are free and whether the chat exists.
 */
final class RegistrationForm
{
    /** Maximum lengths, as in the database (u_nick, u_mail) */
    public const MAX_NICK = 20;
    public const MAX_MAIL = 100;
    /** Webkicks servers */
    public const SERVERS = [1, 2, 3, 4];

    public readonly string $nick;
    public readonly int $server;
    /** Chat name (CID) from the name or the chat's address, or null if it isn't a valid one */
    public readonly ?string $chat;
    /** As entered, to show it again */
    public readonly string $chatInput;
    public readonly string $email;
    public readonly string $password;
    public readonly bool $termsAccepted;
    /** @var array<string, string> field => message, in form order */
    public readonly array $errors;

    /** @param array<string, mixed> $post */
    public function __construct(array $post)
    {
        $in = fn (string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';
        $errors = [];

        $this->nick = $in('nickname');
        if (trim($this->nick) === '') {
            $errors['nickname'] = 'Bitte gib einen Nicknamen ein.';
        } elseif (mb_strlen($this->nick) > self::MAX_NICK) {
            $errors['nickname'] = 'Der Nickname darf höchstens ' . self::MAX_NICK . ' Zeichen lang sein.';
        }

        $server = $in('chatserver');
        $this->server = ctype_digit($server) && in_array((int)$server, self::SERVERS, true) ? (int)$server : self::SERVERS[0];
        $this->chatInput = trim($in('chatname'));
        $parsed = Accounts::parseChat($this->chatInput);
        $this->chat = $parsed['name'] ?? null;
        if ($this->chatInput === '') {
            $errors['chatname'] = 'Bitte gib den Namen deines Chats ein.';
        } elseif ($parsed === null) {
            $errors['chatname'] = 'Das ist kein gültiger Chatname. Gib nur den Namen deines Chats ein, z. B. „meinchat“ für https://server1.webkicks.de/meinchat/.';
        } elseif ($parsed['server'] !== null && $parsed['server'] !== $this->server) {
            $errors['chatname'] = "Die Adresse gehört zu Server {$parsed['server']}, ausgewählt ist aber Server {$this->server}.";
        }

        $this->password = $in('passwort1');
        if ($this->password !== $in('passwort2')) {
            $errors['passwort1'] = 'Die beiden Passwörter sind nicht identisch.';
        } elseif (mb_strlen($this->password) < Password::MIN_LENGTH) {
            $errors['passwort1'] = 'Das Passwort muss mindestens ' . Password::MIN_LENGTH . ' Zeichen lang sein.';
        }

        $this->email = trim($in('email'));
        if (mb_strlen($this->email) > self::MAX_MAIL) {
            $errors['email'] = 'Die E-Mail-Adresse darf höchstens ' . self::MAX_MAIL . ' Zeichen lang sein.';
        } elseif ($this->email !== '' && filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Die E-Mail-Adresse hat kein gültiges Format.';
        }

        $this->termsAccepted = $in('agb') === 'ack';
        if (!$this->termsAccepted) {
            $errors['agb'] = 'Du musst die Nutzungsbedingungen akzeptieren.';
        }

        $this->errors = $errors;
    }
}
