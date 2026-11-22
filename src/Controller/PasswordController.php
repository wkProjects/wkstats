<?php

namespace WkStats\Controller;

use WkStats\Database;
use WkStats\Http\Response;
use WkStats\Password;
use WkStats\View;

/**
 * Password reset in two steps:
 *  1. /passwort          – request a link by nickname or e-mail address. The request only goes into the
 *                          `resetRequests` queue; cron/password_resets.php looks up the account and sends
 *                          the mail. So the page does the same work whether an account exists or not.
 *  2. /passwort/{token}  – set a new password via the link from the mail.
 * Only the SHA-256 hash of the token is stored; the link is valid for one hour and works once.
 * A successful POST redirects (303) to /passwort?gesendet or ?gespeichert, so reloading doesn't resubmit.
 */
final class PasswordController
{
    /** Variables every render of password.html.twig gets, so the template needs no "is defined" checks. */
    private const DEFAULTS = ['form' => null, 'done' => null, 'error' => null];

    public function request(): Response
    {
        $done = match (true) {
            isset($_GET['gesendet']) => 'sent',
            isset($_GET['gespeichert']) => 'saved',
            default => null,
        };
        return self::page(['form' => $done === null ? 'request' : null, 'done' => $done]);
    }

    public function sendLink(): Response
    {
        $input = trim((string)($_POST['login'] ?? ''));
        if ($input === '') {
            return self::page(['form' => 'request', 'error' => 'Bitte gib deinen Nickname oder deine E-Mail-Adresse ein.'], 422);
        }
        // Always exactly one INSERT, whether an account exists or not (no timing differences).
        // The answer is the same in every case, so nobody can find out which nicknames or addresses exist.
        Database::query("INSERT INTO `resetRequests` (`r_login`,`r_time`) VALUES (?,?)", [mb_substr($input, 0, 100), time()]);
        return Response::redirect('/passwort?gesendet', 303);
    }

    public function resetForm(string $token): Response
    {
        $account = $this->account($token);
        if ($account === null) {
            return $this->invalidLink();
        }
        return $this->resetPage($token, $account);
    }

    public function reset(string $token): Response
    {
        $account = $this->account($token);
        if ($account === null) {
            return $this->invalidLink();
        }
        $pass1 = (string)($_POST['passwort1'] ?? '');
        $pass2 = (string)($_POST['passwort2'] ?? '');
        if (mb_strlen($pass1) < Password::MIN_LENGTH) {
            return $this->resetPage($token, $account, 'Das neue Passwort muss mindestens ' . Password::MIN_LENGTH . ' Zeichen lang sein.');
        }
        if ($pass1 !== $pass2) {
            return $this->resetPage($token, $account, 'Die beiden Passwörter sind nicht identisch!');
        }
        // The token condition makes sure the link can only be used once, even with two parallel submits
        $updated = Database::query(
            "UPDATE `userData` SET `u_pass`=?, `u_reset_hash`=NULL, `u_reset_expires`=NULL, `u_login_failures`=0, `u_login_locked_until`=NULL WHERE `u_id`=? AND `u_reset_hash`=?",
            [Password::hash($pass1), $account['u_id'], hash('sha256', $token)],
        );
        if ($updated->rowCount() !== 1) {
            return $this->invalidLink();
        }
        return Response::redirect('/passwort?gespeichert', 303);
    }

    /** @return array{u_id: int|string, u_nick: string}|null account for a valid, unexpired token */
    private function account(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{64}$/D', $token)) {
            return null;
        }
        $row = Database::fetch(Database::query(
            "SELECT `u_id`,`u_nick` FROM `userData` WHERE `u_reset_hash`=? AND `u_reset_expires`>=? LIMIT 1",
            [hash('sha256', $token), time()],
        ));
        return $row ?: null;
    }

    /** @param array{u_id: int|string, u_nick: string} $account */
    private function resetPage(string $token, array $account, ?string $error = null): Response
    {
        return self::page([
            'form' => 'reset',
            'token' => $token,
            'nick' => $account['u_nick'],
            'minLength' => Password::MIN_LENGTH,
            'error' => $error,
        ], $error === null ? 200 : 422);
    }

    /** @param array<string, mixed> $vars */
    private static function page(array $vars, int $status = 200): Response
    {
        return View::page('password.html.twig', $vars + self::DEFAULTS, $status);
    }

    private function invalidLink(): Response
    {
        return self::page(['form' => null, 'done' => 'invalid'], 404);
    }
}
