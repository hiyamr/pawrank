<?php
declare(strict_types=1);

// Errors go to the PHP error log, never to the visitor.
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Escape a value for HTML output.
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// The one shared PDO connection.
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $root = dirname(__DIR__);
        $c = require is_file("$root/config.php") ? "$root/config.php" : "$root/config.example.php";
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}
