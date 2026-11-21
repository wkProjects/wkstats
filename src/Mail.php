<?php

namespace WkStats;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class Mail
{
    /** Send a plain-text mail. Throws on failure (Symfony Mailer exceptions). */
    public static function send(string $to, string $subject, string $text): void
    {
        $mailer = new Mailer(Transport::fromDsn($_ENV['MAILER_DSN']));
        $mailer->send(
            (new Email())
                ->from(new Address("system@wkstats.de", "wkStats"))
                ->to($to)
                ->subject($subject)
                ->text($text)
        );
    }
}
