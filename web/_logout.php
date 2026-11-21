<?php
use WkStats\Session;
use WkStats\Url;

	require_once __DIR__ . '/../bootstrap.php';
	Session::start();
	if (session_status() === PHP_SESSION_ACTIVE) {
		$_SESSION = [];
		session_destroy();
	}
	// Remove the cookie(s) too, so the browser doesn't keep sending a dead session ID
	setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true]);
	Session::deleteLegacyCookie();

	Url::redirect(URL);
?>
