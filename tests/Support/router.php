<?php

declare(strict_types=1);

// Router script for PHP's built-in test server: mirrors the front controller fallback of web/.htaccess.

$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Fake Webkicks for the server-side lookups (WEBKICKS_FETCH_URL in WebServer.php), so tests need no network:
// /__webkicks/{server}/{chat}[/active/text]. Chats named "gibtsnicht…" don't exist, "gesperrt…" are blocked,
// every other chat exists and has nobody online.
if (preg_match('#^/__webkicks/\d/([^/]+)(/active/text)?/?$#', $path, $m)) {
    $chat = rawurldecode($m[1]);
    if (str_starts_with($chat, 'gibtsnicht')) {
        http_response_code(404);
        echo 'Not Found';
    } elseif (!empty($m[2])) {
        echo 'Ungültiger Chatname';
    } else {
        echo str_starts_with($chat, 'gesperrt') ? 'Chat gesperrt.' : "<title>$chat</title>";
    }
    return true;
}

// Existing files are served as usual, everything else goes to the front controller (fallback rule in web/.htaccess)
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
if ($path !== '/' && !str_contains($path, '..') && is_file($file)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
return true;
