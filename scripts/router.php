<?php

/**
 * Safe PHP built-in server router for Kantor AI.
 * Avoids Laravel's default server.php `file_put_contents('php://stdout', ...)`
 * which emits `errno=5 Input/output error` if the parent terminal/PTY closes.
 */
$publicPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if ($uri !== '/' && is_file($publicPath . $uri)) {
    return false;
}

require_once $publicPath . DIRECTORY_SEPARATOR . 'index.php';
