<?php
// Router script for PHP's built-in test server: mirrors the front controller fallback of web/.htaccess.
// Existing files and directories are served as usual, everything else (and "/") goes to web/app.php.

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
if ($path !== '/' && !str_contains($path, '..') && (is_file($file) || is_dir($file))) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/app.php';
require $_SERVER['DOCUMENT_ROOT'] . '/app.php';
