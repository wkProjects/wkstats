<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkProjects\WebCore\DuplicateKeyException;
use WkProjects\WebCore\Password;
use WkProjects\WebCore\StaleAccountException;
use WkProjects\WebCore\Users;
use WkStats\Accounts;
use WkStats\Layout;
use WkStats\ProfileForm;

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
        $user = $this->app->member();
        $mail = $this->app->db->value('SELECT mail FROM users WHERE id = ?', [$user['id']]);
        $chat = $this->app->db->one('SELECT invisible, page, title, name FROM chats WHERE id = ?', [$this->app->memberChat()['id']]);
        if ($mail === null || $chat === null) {
            return $this->staleAccount();
        }
        return $this->form(ProfileForm::fromAccount($mail, $user['style'], $chat), saved: $this->request->query->has('gespeichert'));
    }

    public function save(): Response
    {
        $user = $this->app->member();
        $id = $user['id'];
        $chatId = $this->app->memberChat()['id'];
        $session = $this->app->session();
        $version = $session->passwordVersion();
        $mail = $this->app->db->value('SELECT mail FROM users WHERE id = ?', [$id]);
        // An older tab must never apply a reset to a different chat after cleanup.
        if ($mail === null || $this->post('chat_id') !== (string)$chatId) {
            return $this->staleAccount();
        }
        $form = ProfileForm::fromPost($this->request->request->all(), $user['style']);
        $errors = $form->errors;
        if (!$this->app->auth()->confirm($id, $this->post('verify'))) {
            $errors = ['verify' => 'Das angegebene Passwort ist falsch. Nach mehreren Fehlversuchen sind Login und Änderungen für 15 Minuten gesperrt.'] + $errors;
            return $this->form($form, $errors, status: 422);
        }

        try {
            // Deleting needs nothing else from the form.
            if ($form->delete) {
                if (!$this->app->accounts->deleteUser($id, $version, $mail)) {
                    return $this->form($form, ['del' => 'Du bist noch Master eines Chats mit weiteren Verwaltern. Bitte wende dich für die Übergabe an den Support.'], status: 422);
                }
                $session->logout();
                return $this->redirectToRoute('account_deleted', status: 303);
            }
            if ($errors !== []) {
                return $this->form($form, $errors, status: 422);
            }
            $this->app->accounts->saveProfile($id, $chatId, $mail, $version, $form);
        } catch (StaleAccountException) {
            return $this->staleAccount();
        } catch (DuplicateKeyException $e) {
            if ($e->key !== Users::KEY_MAIL) {
                throw $e;
            }
            return $this->form($form, ['email' => Accounts::TAKEN['mail']], status: 422);
        }
        if ($form->newPassword !== null) {
            $session->refreshPasswordVersion($version + 1);
        }
        return $this->redirectToRoute('member_profile', status: 303, query: 'gespeichert');
    }

    private function staleAccount(): Response
    {
        $this->app->session()->logout();
        return $this->redirectToRoute('start', status: 303);
    }

    /** After deleting the account (public: the session is gone by then). */
    public function deleted(): Response
    {
        return $this->page('error.html.twig', [
            'heading' => 'Konto gelöscht',
            'message' => 'Dein Konto wurde gelöscht. Die Logins von Chats ohne weitere Verwalter wurden anonymisiert. Danke, dass du wkstats.de genutzt hast!',
        ]);
    }

    /** @param array<string, string> $errors */
    private function form(ProfileForm $form, array $errors = [], bool $saved = false, int $status = 200): Response
    {
        return $this->page('members/ucp.html.twig', [
            'form' => $form,
            'errors' => $errors,
            'saved' => $saved,
            'styles' => array_column(Layout::DESIGNS, 1),
            'maxLength' => ProfileForm::MAX_LENGTH,
            'minPassword' => Password::MIN_LENGTH,
        ], $status);
    }
}
