<?php
	require_once("includes/functions.inc.php");
	if (session_status() == PHP_SESSION_NONE){
		session_start();
	}
	unset($_SESSION);
	session_destroy();

	redirect(URL);
	die();
?>
