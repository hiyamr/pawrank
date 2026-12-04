<?php
// For PHP's built-in server only: php -S localhost:8000 router.php
// Without it that server answers a wrong address with the homepage or a bare error.
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/' || is_file(__DIR__ . $path)) {
    return false;   // a real page or file: serve it as usual
}

$_SERVER['SCRIPT_NAME'] = '/404.php';
require __DIR__ . '/404.php';
