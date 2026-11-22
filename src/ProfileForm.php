<?php

namespace WkStats;

/**
 * The profile page's form (/ucp): the saved values of an account (fromAccount) or the submitted input,
 * checked without touching the database (fromPost); the controller verifies the current password and
 * whether a changed e-mail address is taken. Unticked checkboxes and empty fields are simply missing from $_POST.
 */
final class ProfileForm
{
    /** Maximum lengths, as in the database (u_mail, u_page, u_title, u_name) and the old form (u_desc) */
    public const MAX_LENGTH = ['email' => 100, 'custom' => 200, 'title' => 100, 'cname' => 12, 'desc' => 500];

    /**
     * @param ?string $newPassword new password in plain text, or null to keep the current one
     * @param bool $reset all three boxes ticked (also $delete)
     * @param array<string, string> $errors field => message, in form order
     */
    public function __construct(
        public readonly string $email,
        public readonly string $page,
        public readonly string $title,
        public readonly string $name,
        public readonly string $desc,
        public readonly int $style,
        public readonly bool $invisible,
        public readonly ?string $newPassword = null,
        public readonly bool $reset = false,
        public readonly bool $delete = false,
        public readonly array $errors = [],
    ) {
    }

    /** @param array<string, mixed> $account userData row */
    public static function fromAccount(array $account): self
    {
        return new self(
            email: $account['u_mail'],
            // Old rows have u_page entity-encoded (htmlentities); saving stores it decoded (Url::safe)
            page: html_entity_decode($account['u_page'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            title: $account['u_title'],
            name: $account['u_name'],
            desc: $account['u_desc'],
            style: $account['u_style'],
            invisible: $account['u_invisible'] === 1,
        );
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $currentStyle): self
    {
        $in = fn (string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';
        $errors = [];

        $email = trim($in('email'));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Deine E-Mail-Adresse hat kein gültiges Format.';
        }

        $newPassword = $in('newpass1') === '' && $in('newpass2') === '' ? null : $in('newpass1');
        $problem = $newPassword === null ? null : Password::problem($newPassword, $in('newpass2'));
        if ($problem !== null) {
            $errors['newpass1'] = $problem;
        }

        // Only checked for a valid http(s) address; the server doesn't load user-supplied URLs
        $custom = trim($in('custom'));
        $page = $custom === '' ? '' : Url::safe($custom);
        if ($custom !== '' && $page === '') {
            $page = $custom;   // shown again as entered
            $errors['custom'] = 'Die Loginseiten-URL ist ungültig. Sie muss mit http:// oder https:// beginnen.';
        }

        $title = strip_tags($in('title'));
        $name = $in('cname');
        $desc = strip_tags($in('desc'));
        foreach (['email' => $email, 'custom' => $page, 'title' => $title, 'cname' => $name, 'desc' => $desc] as $field => $value) {
            if (!isset($errors[$field]) && mb_strlen($value) > self::MAX_LENGTH[$field]) {
                $errors[$field] = 'Höchstens ' . self::MAX_LENGTH[$field] . ' Zeichen erlaubt.';
            }
        }

        $style = $in('style');

        // Three boxes each, so it can't happen by accident; one or two ticked is a mistake worth pointing out
        $boxes = fn (string $prefix): int => count(array_filter([1, 2, 3], fn (int $i): bool => $in($prefix . $i) === '1'));
        if (!in_array($boxes('reset'), [0, 3], true)) {
            $errors['reset'] = 'Zum Zurücksetzen müssen alle drei Boxen aktiviert sein.';
        }
        if (!in_array($boxes('del'), [0, 3], true)) {
            $errors['del'] = 'Zum Löschen müssen alle drei Boxen aktiviert sein.';
        }

        return new self(
            email: $email,
            page: $page,
            title: $title,
            name: $name,
            desc: $desc,
            style: ctype_digit($style) && array_key_exists((int)$style, Style::NAMES) ? (int)$style : $currentStyle,
            invisible: $in('invisible') === '1',
            newPassword: $newPassword,
            reset: $boxes('reset') === 3,
            delete: $boxes('del') === 3,
            errors: $errors,
        );
    }
}
