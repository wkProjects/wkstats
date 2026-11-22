<?php

namespace WkStats;

/**
 * Input of the profile page (/ucp), checked without touching the database: the controller verifies the
 * current password and whether a changed e-mail address is taken. Unticked checkboxes and empty fields
 * are simply missing from $_POST.
 */
final class ProfileForm
{
    /** Maximum lengths, as in the database (u_mail, u_page, u_title, u_name) and the old form (u_desc) */
    public const MAX_LENGTH = ['email' => 100, 'custom' => 200, 'title' => 100, 'cname' => 12, 'desc' => 500];

    /** Values to save (and to show again in the form if something is wrong) */
    public readonly string $email;
    public readonly string $page;
    public readonly string $title;
    public readonly string $name;
    public readonly string $desc;
    public readonly int $style;
    public readonly bool $invisible;
    /** New password in plain text, or null to keep the current one */
    public readonly ?string $newPassword;
    /** All three boxes ticked */
    public readonly bool $reset;
    public readonly bool $delete;
    /** @var array<string, string> field => message, in form order */
    public readonly array $errors;

    /** @param array<string, mixed> $post */
    public function __construct(array $post, int $currentStyle)
    {
        $in = fn (string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';
        $errors = [];

        $this->email = trim($in('email'));
        if ($this->email !== '' && filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Deine E-Mail-Adresse hat kein gültiges Format.';
        }

        $pass1 = $in('newpass1');
        $this->newPassword = $pass1 === '' && $in('newpass2') === '' ? null : $pass1;
        if ($this->newPassword !== null && $pass1 !== $in('newpass2')) {
            $errors['newpass1'] = 'Die beiden neuen Passwörter sind nicht identisch.';
        } elseif ($this->newPassword !== null && mb_strlen($pass1) < Password::MIN_LENGTH) {
            $errors['newpass1'] = 'Das neue Passwort muss mindestens ' . Password::MIN_LENGTH . ' Zeichen lang sein.';
        }

        // Only checked for a valid http(s) address; the server doesn't load user-supplied URLs
        $custom = trim($in('custom'));
        $page = $custom === '' ? '' : Url::safe($custom);
        if ($custom !== '' && $page === '') {
            $page = $custom;   // shown again as entered
            $errors['custom'] = 'Die Loginseiten-URL ist ungültig. Sie muss mit http:// oder https:// beginnen.';
        }
        $this->page = $page;

        $this->title = strip_tags($in('title'));
        $this->name = $in('cname');
        $this->desc = strip_tags($in('desc'));

        foreach (['email' => $this->email, 'custom' => $this->page, 'title' => $this->title, 'cname' => $this->name, 'desc' => $this->desc] as $field => $value) {
            if (!isset($errors[$field]) && mb_strlen($value) > self::MAX_LENGTH[$field]) {
                $errors[$field] = 'Höchstens ' . self::MAX_LENGTH[$field] . ' Zeichen erlaubt.';
            }
        }

        $style = $in('style');
        $this->style = ctype_digit($style) && array_key_exists((int)$style, Style::NAMES) ? (int)$style : $currentStyle;
        $this->invisible = $in('invisible') === '1';

        // Three boxes each, so it can't happen by accident; one or two ticked is a mistake worth pointing out
        $boxes = fn (string $prefix): int => count(array_filter([1, 2, 3], fn (int $i): bool => $in($prefix . $i) === '1'));
        $this->reset = $boxes('reset') === 3;
        $this->delete = $boxes('del') === 3;
        if (!in_array($boxes('reset'), [0, 3], true)) {
            $errors['reset'] = 'Zum Zurücksetzen müssen alle drei Boxen aktiviert sein.';
        }
        if (!in_array($boxes('del'), [0, 3], true)) {
            $errors['del'] = 'Zum Löschen müssen alle drei Boxen aktiviert sein.';
        }

        $this->errors = $errors;
    }
}
