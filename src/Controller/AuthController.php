<?php

namespace WkStats\Controller;

use WkStats\Auth;
use WkStats\Http\Response;
use WkStats\Session;
use WkStats\View;

/** Login box in the sidebar (POST /login) and logout button (POST /logout). */
final class AuthController
{
    public static function login(): Response
    {
        $error = Auth::attempt((string)($_POST['nickname'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($error === null) {
            return Response::redirect('/');
        }
        return View::page('error.html.twig', ['heading' => 'Fehler!', 'message' => $error], 422);
    }

    public static function logout(): Response
    {
        Session::end();
        return Response::redirect('/');
    }
}
