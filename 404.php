<?php
declare(strict_types=1);

// Shown for any address that is not a page of the site. Reached through router.php under
// PHP's built-in server and through the rewrite rule in .htaccess under Apache.
require_once __DIR__ . '/includes/bootstrap.php';

// The site's links are relative. A wrong address inside a folder that does not exist
// (such as /results/2024) would break them, so point them back at the site's own folder.
$home = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
$asked = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (substr($asked, 0, (int) strrpos($asked, '/') + 1) !== $home) {
    define('PAWRANK_BASE', $home);
}

render_message(404, 'Page not found', 'There is no page at this address. It may have been mistyped, or the link may be out of date.');
