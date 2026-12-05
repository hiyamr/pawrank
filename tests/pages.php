<?php
declare(strict_types=1);

// Requests real pages from a running copy of the site and checks what comes back.
// Command line only, and it only reads:
//   php tests/pages.php                          against http://localhost:8000
//   php tests/pages.php http://localhost/pawrank  against another address

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$failed = 0;

// Returns [status code, body], without following redirects.
function request(string $url, ?array $post = null): array
{
    $body = @file_get_contents($url, false, stream_context_create(['http' => [
        'method' => $post === null ? 'GET' : 'POST',
        'header' => $post === null ? '' : 'Content-Type: application/x-www-form-urlencoded',
        'content' => $post === null ? '' : http_build_query($post),
        'ignore_errors' => true,   // a 400 or 404 page is an answer, not a failure
        'follow_location' => 0,
        'timeout' => 10,
    ]]));
    if ($body === false) {
        fwrite(STDERR, "No answer from $url. Is the site running?\n");
        exit(1);
    }

    return [(int) explode(' ', $http_response_header[0])[1], $body];
}

function check(string $label, bool $ok): void
{
    global $failed;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $label . "\n";
}

$status = [
    '/' => 200,
    '/owner.php?id=12' => 200,
    '/search.php?q=emily' => 200,
    '/login.php' => 200,
    '/register.php' => 200,
    '/owner.php' => 400,
    '/owner.php?id=abc' => 400,
    '/owner.php?id=12%0A' => 400,   // a trailing newline once slipped past the ID check
    '/owner.php?id=999999' => 404,
    '/nope' => 404,
    '/nope.php' => 404,
    '/results/2024' => 404,
    '/logout.php' => 302,           // a GET signs nobody out; it only redirects
];
foreach ($status as $path => $expected) {
    [$code] = request($base . $path);
    check("$path answers $expected" . ($code === $expected ? '' : " (got $code)"), $code === $expected);
}

[, $home] = request("$base/");
check('homepage has the welcome sentence', preg_match('/Welcome to Poppleton Dog Show! This year (<strong>)?\d+(<\/strong>)? owners entered/', $home) === 1);

[, $missing] = request("$base/results/2024");
check('a wrong address inside a folder still finds the stylesheet', str_contains($missing, '<base href='));

[$code, $login] = request("$base/login.php", ['username' => 'someone', 'password' => 'whatever-it-is']);
check('sign-in without the form token is refused', $code === 200 && str_contains($login, 'This form expired'));

[, $accented] = request("$base/search.php?q=" . rawurlencode(str_repeat('é', 26)));
check('26 accented letters are within the 50 character limit', !str_contains($accented, 'Keep the search'));
[, $long] = request("$base/search.php?q=" . str_repeat('a', 51));
check('51 characters are over it', str_contains($long, 'Keep the search'));

echo $failed === 0 ? "All checks passed.\n" : "$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
