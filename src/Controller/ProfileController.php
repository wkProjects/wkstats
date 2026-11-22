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
    public function show(): Response
    {
        $account = $this->account();
        return $this->page([
            'values' => [
                // Old rows have u_page entity-encoded (htmlentities); saving stores it decoded (Url::safe)
                'email' => $account['u_mail'], 'custom' => html_entity_decode($account['u_page'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'title' => $account['u_title'],
                'cname' => $account['u_name'], 'desc' => $account['u_desc'],
                'style' => (int)$account['u_style'], 'invisible' => (int)$account['u_invisible'] === 1,
            ],
            'saved' => isset($_GET['gespeichert']),
        ]);
    }

    public function save(): Response
    {
        $account = $this->account();
        $form = new ProfileForm($_POST, (int)$account['u_style']);
        $errors = $form->errors;
        if (!password_verify((string)($_POST['verify'] ?? ''), $account['u_pass'])) {
            $errors = ['verify' => 'Das angegebene Passwort ist falsch.'] + $errors;
        } elseif ($form->delete && !isset($errors['del'])) {
            // Deleting needs nothing else from the form
            Accounts::delete((int)$account['u_id']);
            Session::end();
            return Response::redirect('/konto-geloescht', 303);
        }
        // The database compares case-insensitively, so the own address in other case would count as taken
        if ($errors === [] && mb_strtolower($form->email) !== mb_strtolower($account['u_mail']) && Accounts::mailInUse($form->email)) {
            $errors['email'] = 'Diese E-Mail-Adresse wird bereits verwendet.';
        }
        if ($errors !== []) {
            return $this->page([
                'values' => [
                    'email' => $form->email, 'custom' => $form->page, 'title' => $form->title,
                    'cname' => $form->name, 'desc' => $form->desc, 'style' => $form->style, 'invisible' => $form->invisible,
                ],
                'errors' => $errors,
            ], 422);
        }

        $id = (int)$account['u_id'];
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
    public function deleted(): Response
    {
        return View::page('error.html.twig', [
            'heading' => 'Konto gelöscht',
            'message' => 'Dein Konto wurde gelöscht und die bisher gezählten Logins deines Chats anonymisiert. Danke, dass du wkstats.de genutzt hast!',
        ]);
    }

    /** @return array<string, mixed> the logged-in account's row */
    private function account(): array
    {
        $row = Database::fetch(Database::query(
            "SELECT `u_id`,`u_pass`,`u_mail`,`u_style`,`u_invisible`,`u_page`,`u_title`,`u_name`,`u_desc` FROM `userData` WHERE `u_id`=?",
            [Layout::member()['id']],
        ));
        if ($row === false) {
            throw new \LogicException('Logged-in account not found');   // Layout::user() already checked it exists
        }
        return $row;
    }

    /** @param array<string, mixed> $vars */
    private function page(array $vars, int $status = 200): Response
    {
        return View::page('members/ucp.html.twig', $vars + [
            'errors' => [],
            'saved' => false,
            'styles' => Style::NAMES,
            'maxLength' => ProfileForm::MAX_LENGTH,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
