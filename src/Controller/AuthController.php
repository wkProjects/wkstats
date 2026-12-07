<?php

declare(strict_types=1);

namespace WkStats\Controller;

use Symfony\Component\HttpFoundation\Response;
use WkStats\Auth;
use WkStats\Session;

/** Login box in the sidebar (POST /login) and logout button (POST /logout). */
final class AuthController extends Controller
{
    public function login(): Response
    {
        $error = (new Auth($this->app->db))->attempt($this->post('nickname'), $this->post('password'));
        if ($error === null) {
            return $this->redirectToRoute('start');
        }
        return $this->page('error.html.twig', ['heading' => 'Fehler!', 'message' => $error], 422);
    }

    public function logout(): Response
    {
        Session::logout();
        return $this->redirectToRoute('start');
    }
}
