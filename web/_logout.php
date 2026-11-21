<?php
	require_once("includes/functions.inc.php");
	startSession();
	if (session_status() === PHP_SESSION_ACTIVE) {
		$_SESSION = [];
		session_destroy();
	}
	// Remove the cookie(s) too, so the browser doesn't keep sending a dead session ID
	setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true]);
	deleteLegacySessionCookie();

	redirect(URL);
?>
