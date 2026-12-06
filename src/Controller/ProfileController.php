<?php

declare(strict_types=1);

namespace WkStats\Controller;

use WkStats\Accounts;
use WkStats\DuplicateKeyException;
use WkStats\Http\Response;
use WkStats\Layout;
use WkStats\Password;
use WkStats\ProfileForm;
use WkStats\Session;

/**
 * /ucp: change e-mail address, password, profile, design and toplist visibility, reset the statistics or
 * delete the account. Members only. Every change needs the current password and the session's CSRF token
 * (checked in web/index.php). Errors show the form again with the entered values (422);
 * after saving, a 303 redirect to /ucp?gespeichert, so reloading doesn't submit again.
 */
final class ProfileController extends Controller
{
    public function show(): Response
    {
        return $this->form(ProfileForm::fromAccount($this->account()), saved: isset($_GET['gespeichert']));
    }

    public function save(): Response
    {
        $account = $this->account();
        $form = ProfileForm::fromPost($_POST, $account['u_style']);
        $errors = $form->errors;
        if (!password_verify(self::post('verify'), $account['u_pass'])) {
            $errors = ['verify' => 'Das angegebene Passwort ist falsch.'] + $errors;
        } elseif ($form->delete && !isset($errors['del'])) {
            // Deleting needs nothing else from the form
            $this->app->accounts->delete($account['u_id']);
            Session::logout();
            return Response::redirect('/konto-geloescht', 303);
        }
        // The database compares case-insensitively, so the own address in other case would count as taken
        if ($errors === [] && mb_strtolower($form->email) !== mb_strtolower($account['u_mail']) && $this->app->accounts->mailInUse($form->email)) {
            $errors['email'] = Accounts::TAKEN['mail'];
        }
        if ($errors !== []) {
            return $this->form($form, $errors, status: 422);
        }

        $id = $account['u_id'];
        $db = $this->app->db;
        $passwordHash = $form->newPassword === null ? null : Password::hash($form->newPassword);
        $mailChanged = $form->email !== $account['u_mail'];
        try {
            $db->transaction(function () use ($db, $form, $id, $passwordHash, $mailChanged): void {
                if ($form->reset) {
                    $db->query("UPDATE `userData` SET `u_time`=? WHERE `u_id`=?", [time(), $id]);
                    $this->app->accounts->anonymizeLogins($id);
                }
                $db->query(
                    "UPDATE `userData` SET `u_mail`=?,`u_invisible`=?,`u_style`=?,`u_page`=?,`u_title`=?,`u_name`=?,`u_desc`=? WHERE `u_id`=?",
                    [$form->email, (int)$form->invisible, $form->style, $form->page, $form->title, $form->name, $form->desc, $id],
                );
                if ($mailChanged) {
                    // A reset link went to the old address, which may be why it is changed: it stops working
                    $db->query("UPDATE `userData` SET `u_reset_hash`=NULL, `u_reset_expires`=NULL WHERE `u_id`=?", [$id]);
                }
                // The password only if it changes, so saving can't write back the hash read before (a reset may have
                // replaced it meanwhile). A reset link sent before is for the old password: it stops working.
                if ($passwordHash !== null) {
                    $db->query(
                        "UPDATE `userData` SET `u_pass`=?, `u_reset_hash`=NULL, `u_reset_expires`=NULL WHERE `u_id`=?",
                        [$passwordHash, $id],
                    );
                }
            });
        } catch (DuplicateKeyException $e) {
            if ($e->key !== 'mail') {
                throw $e;
            }
            // Another account took the address after the check above. Rolled back: nothing of the form is stored
            return $this->form($form, ['email' => Accounts::TAKEN['mail']], status: 422);
        }
        return Response::redirect('/ucp?gespeichert', 303);
    }

    /** After deleting the account (public: the session is gone by then). */
    public function deleted(): Response
    {
        return $this->page('error.html.twig', [
            'heading' => 'Konto gelöscht',
            'message' => 'Dein Konto wurde gelöscht und die bisher gezählten Logins deines Chats anonymisiert. Danke, dass du wkstats.de genutzt hast!',
        ]);
    }

    /** @return array<string, mixed> the logged-in account's row */
    private function account(): array
    {
        return $this->app->db->one(
            "SELECT `u_id`,`u_pass`,`u_mail`,`u_style`,`u_invisible`,`u_page`,`u_title`,`u_name`,`u_desc` FROM `userData` WHERE `u_id`=?",
            [$this->app->member()['id']],
        ) ?? throw new \LogicException('Logged-in account not found');   // App::user() already checked it exists
    }

    /** @param array<string, string> $errors */
    private function form(ProfileForm $form, array $errors = [], bool $saved = false, int $status = 200): Response
    {
        return $this->page('members/ucp.html.twig', [
            'form' => $form,
            'errors' => $errors,
            'saved' => $saved,
            'styles' => array_column(Layout::DESIGNS, 1),   // u_style => name
            'maxLength' => ProfileForm::MAX_LENGTH,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
