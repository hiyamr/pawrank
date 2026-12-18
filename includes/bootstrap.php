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

// Username of the signed-in user, or null for a visitor.
function current_user(): ?string
{
    return $_SESSION['user'] ?? null;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

// The page each role works from, for the header and for after sign-in.
function role_home(string $role): array
{
    return match ($role) {
        'owner' => ['my-dogs.php', 'My dogs'],
        'judge' => ['judging.php', 'Judging'],
        'admin' => ['admin.php', 'Admin'],
        default => ['index.php', 'Leaderboard'],
    };
}

// Adds the file's change time to its link, so browsers fetch the new copy after an update.
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . $path;
    return is_file($file) ? $path . '?v=' . filemtime($file) : $path;
}

// Show a short message page (errors, not-found) and stop.
function render_message(int $status, string $heading, string $message): never
{
    http_response_code($status);
    $title = $heading;
    require __DIR__ . '/header.php';
    echo '<main class="wrap page"><h1>' . e($heading) . '</h1><p class="lead">' . e($message) . '</p>'
        . '<p><a class="back" href="index.php">Back to the leaderboard</a></p></main>';
    require __DIR__ . '/footer.php';
    exit;
}

if (PHP_SAPI !== 'cli') {
    // Buffer output so a failure mid-page can be replaced by a clean error page.
    ob_start();

    set_exception_handler(function (Throwable $e): void {
        error_log('PawRank: ' . get_class($e) . ': ' . $e->getMessage());
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        render_message(
            500,
            'Results are unavailable',
            'PawRank could not load the show results just now. Check that the database is running and try again.'
        );
    });

    ini_set('session.use_strict_mode', '1');
    session_name('pawrank_session');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}
