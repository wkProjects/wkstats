<?php

namespace WkStats;

/** Site address and URL validation. */
final class Url
{
    /**
     * Public address of the site for links in e-mails, or null if not configured.
     * Never taken from request headers (Host / X-Forwarded-*), and also works in cron (CLI).
     * Sources, first one set wins (container variables, hence getenv() first):
     *  - COOLIFY_URL: set by Coolify; with several domains a comma-separated list, the first entry is used
     *  - DDEV_PRIMARY_URL: set by DDEV for local development
     */
    public static function site(): ?string
    {
        foreach (['COOLIFY_URL', 'DDEV_PRIMARY_URL'] as $name) {
            $value = (string)(getenv($name) ?: ($_ENV[$name] ?? ($_SERVER[$name] ?? '')));
            $first = trim(explode(",", $value)[0]);
            if ($first !== '') {
                return rtrim($first, "/") . "/";
            }
        }
        return null;
    }

    /**
     * Return $url if it is a valid http(s) URL, otherwise "". Blocks javascript:, data:,
     * file paths and PHP stream wrappers (php://, phar:// ...).
     */
    public static function safe($url): string
    {
        $url = trim(html_entity_decode((string)$url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (!preg_match('~^https?://~i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return "";
        }
        return $url;
    }
}
