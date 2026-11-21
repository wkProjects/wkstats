<?php

namespace WkStats;

final class Cron
{
    /**
     * Allow cron scripts only from the command line, or over HTTP with the secret from CRON_TOKEN
     * sent as "X-Cron-Token" header. IP-based rules alone don't work behind a reverse proxy.
     */
    public static function requireAccess(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        $token = (string)($_ENV['CRON_TOKEN'] ?? '');
        $given = (string)($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
        if ($token === '' || !hash_equals($token, $given)) {
            http_response_code(403);
            exit("Forbidden\n");
        }
    }
}
