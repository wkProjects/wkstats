<?php

namespace WkStats;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class Mail
{
    /** Maximum length of an address, as in the database (u_mail) */
    public const MAX_LENGTH = 100;

    /** What is wrong with an address entered in a form, or null if it can be used. Empty is fine (it is optional). */
    public static function problem(string $address): ?string
    {
        return match (true) {
            mb_strlen($address) > self::MAX_LENGTH => 'Die E-Mail-Adresse darf höchstens ' . self::MAX_LENGTH . ' Zeichen lang sein.',
            $address !== '' && filter_var($address, FILTER_VALIDATE_EMAIL) === false => 'Die E-Mail-Adresse hat kein gültiges Format.',
            default => null,
        };
    }

    private static ?Mailer $mailer = null;

    /** Send a plain-text mail. Throws on failure (Symfony Mailer exceptions). */
    public static function send(string $to, string $subject, string $text): void
    {
        self::mailer()->send(
            (new Email())
                ->from(new Address("system@wkstats.de", "wkStats"))
                ->to($to)
                ->subject($subject)
                ->text($text)
        );
    }

    /**
     * One mailer per process: cron/password_resets.php sends a batch of mails over the same SMTP connection
     * instead of connecting (and logging in) again for every mail. Created on the first mail, so pages that
     * send none need no MAILER_DSN.
     */
    private static function mailer(): Mailer
    {
        return self::$mailer ??= new Mailer(Transport::fromDsn(
            (string)($_ENV['MAILER_DSN'] ?? '') ?: throw new \RuntimeException('MAILER_DSN is not set'),
        ));
    }
}
