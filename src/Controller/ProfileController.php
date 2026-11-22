<?php

namespace WkStats\Controller;

use WkStats\Accounts;
use WkStats\Database;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\Password;
use WkStats\ProfileForm;
use WkStats\Session;
use WkStats\Style;
use WkStats\View;

/**
 * /ucp: change e-mail address, password, profile, design and toplist visibility, reset the statistics or
 * delete the account. Members only. Every change needs the current password (that is also what protects
 * the form against cross-site requests). Errors show the form again with the entered values (422);
 * after saving, a 303 redirect to /ucp?gespeichert, so reloading doesn't submit again.
 */
final class ProfileController
{
    public static function show(): Response
    {
        return self::page(ProfileForm::fromAccount(self::account()), saved: isset($_GET['gespeichert']));
    }

    public static function save(): Response
    {
        $account = self::account();
        $form = ProfileForm::fromPost($_POST, $account['u_style']);
        $errors = $form->errors;
        if (!password_verify((string)($_POST['verify'] ?? ''), $account['u_pass'])) {
            $errors = ['verify' => 'Das angegebene Passwort ist falsch.'] + $errors;
        } elseif ($form->delete && !isset($errors['del'])) {
            // Deleting needs nothing else from the form
            Accounts::delete($account['u_id']);
            Session::end();
            return Response::redirect('/konto-geloescht', 303);
        }
        // The database compares case-insensitively, so the own address in other case would count as taken
        if ($errors === [] && mb_strtolower($form->email) !== mb_strtolower($account['u_mail']) && Accounts::mailInUse($form->email)) {
            $errors['email'] = 'Diese E-Mail-Adresse wird bereits verwendet.';
        }
        if ($errors !== []) {
            return self::page($form, $errors, status: 422);
        }

        $id = $account['u_id'];
        Database::transaction(function () use ($form, $account, $id): void {
            if ($form->reset) {
                Database::query("UPDATE `userData` SET `u_time`=? WHERE `u_id`=?", [time(), $id]);
                Accounts::anonymizeLogins($id);
            }
            Database::query(
                "UPDATE `userData` SET `u_pass`=?,`u_mail`=?,`u_invisible`=?,`u_style`=?,`u_page`=?,`u_title`=?,`u_name`=?,`u_desc`=? WHERE `u_id`=?",
                [
                    $form->newPassword === null ? $account['u_pass'] : Password::hash($form->newPassword),
                    $form->email, (int)$form->invisible, $form->style, $form->page, $form->title, $form->name, $form->desc, $id,
                ],
            );
        });
        return Response::redirect('/ucp?gespeichert', 303);
    }

    /** After deleting the account (public: the session is gone by then). */
    public static function deleted(): Response
    {
        return View::page('error.html.twig', [
            'heading' => 'Konto gelöscht',
            'message' => 'Dein Konto wurde gelöscht und die bisher gezählten Logins deines Chats anonymisiert. Danke, dass du wkstats.de genutzt hast!',
        ]);
    }

    /** @return array<string, mixed> the logged-in account's row */
    private static function account(): array
    {
        return Database::one(
            "SELECT `u_id`,`u_pass`,`u_mail`,`u_style`,`u_invisible`,`u_page`,`u_title`,`u_name`,`u_desc` FROM `userData` WHERE `u_id`=?",
            [Layout::member()['id']],
        ) ?? throw new \LogicException('Logged-in account not found');   // Layout::user() already checked it exists
    }

    /** @param array<string, string> $errors */
    private static function page(ProfileForm $form, array $errors = [], bool $saved = false, int $status = 200): Response
    {
        return View::page('members/ucp.html.twig', [
            'form' => $form,
            'errors' => $errors,
            'saved' => $saved,
            'styles' => array_column(Style::DESIGNS, 1),   // u_style => name
            'maxLength' => ProfileForm::MAX_LENGTH,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
