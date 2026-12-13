<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkProjects\WebCore\DuplicateKeyException;
use WkProjects\WebCore\Password;
use WkStats\Accounts;
use WkStats\Layout;
use WkStats\ProfileForm;

use function Symfony\Component\Clock\now;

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
        return $this->form(ProfileForm::fromAccount($this->account()), saved: $this->request->query->has('gespeichert'));
    }

    public function save(): Response
    {
        $account = $this->account();
        $form = ProfileForm::fromPost($this->request->request->all(), $account['u_style']);
        $errors = $form->errors;
        if (!$this->app->auth()->confirm((int) $account['u_id'], $this->post('verify'))) {
            $errors = ['verify' => 'Das angegebene Passwort ist falsch. Nach mehreren Fehlversuchen sind Login und Änderungen für 15 Minuten gesperrt.'] + $errors;
        } elseif ($form->delete && !isset($errors['del'])) {
            // Deleting needs nothing else from the form
            $this->app->accounts->delete($account['u_id']);
            $this->app->session()->logout();
            return $this->redirectToRoute('account_deleted', status: 303);
        }
        if ($errors !== []) {
            return $this->form($form, $errors, status: 422);
        }

        $id = $account['u_id'];
        $db = $this->app->db;
        $passwordHash = $form->newPassword === null ? null : Password::hash($form->newPassword);
        $mailChanged = $form->email !== $account['u_mail'];
        $session = $this->app->session();
        $version = (int) $session->value('u_password_version');
        try {
            $saved = $db->transaction(function () use ($db, $form, $id, $passwordHash, $mailChanged, $version): bool {
                // A concurrent reset or password change wins over this stale form.
                if ($passwordHash !== null) {
                    $changed = $db->query(
                        'UPDATE `userData` SET `u_pass` = ?, `u_password_version` = `u_password_version` + 1,
                            `u_reset_hash` = NULL, `u_reset_expires` = NULL WHERE `u_id` = ? AND `u_password_version` = ?',
                        [$passwordHash, $id, $version],
                    );
                    if ($changed->rowCount() !== 1) {
                        return false;
                    }
                }
                $db->query(
                    "UPDATE `userData` SET `u_mail`=?,`u_invisible`=?,`u_style`=?,`u_page`=?,`u_title`=?,`u_name`=? WHERE `u_id`=?",
                    [$form->email, (int)$form->invisible, $form->style, $form->page, $form->title, $form->name, $id],
                );
                if ($form->reset) {
                    $db->query("UPDATE `userData` SET `u_time`=? WHERE `u_id`=?", [now()->getTimestamp(), $id]);
                    $this->app->accounts->anonymizeLogins($id);
                }
                if ($mailChanged && $passwordHash === null) {
                    // A reset link went to the old address, which may be why it is changed: it stops working
                    $db->query("UPDATE `userData` SET `u_reset_hash`=NULL, `u_reset_expires`=NULL WHERE `u_id`=?", [$id]);
                }
                return true;
            });
        } catch (DuplicateKeyException $e) {
            if ($e->key !== 'mail') {
                throw $e;
            }
            // The address belongs to another account. Rolled back: nothing of the form is stored
            return $this->form($form, ['email' => Accounts::TAKEN['mail']], status: 422);
        }
        if (!$saved) {
            $session->logout();
            return $this->redirectToRoute('start', status: 303);
        }
        if ($passwordHash !== null) {
            $session->login($id, ['u_password_version' => $version + 1, 'u_lastnews' => (int) $session->value('u_lastnews')]);
        }
        return $this->redirectToRoute('member_profile', status: 303, query: 'gespeichert');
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
            "SELECT `u_id`,`u_pass`,`u_mail`,`u_style`,`u_invisible`,`u_page`,`u_title`,`u_name` FROM `userData` WHERE `u_id`=?",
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
