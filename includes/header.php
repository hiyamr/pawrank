<?php
// Shared page top. Expects $title; optional $pageScripts (extra script files for this page).
$navUser = current_user();
// This file shares variables with the page that includes it, so its own are prefixed.
$navScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navCurrent = fn(string $file): string => $navScript === $file ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a3035">
    <meta name="color-scheme" content="dark">
    <title><?= e($title) ?> | PawRank</title>
<?php if (defined('PAWRANK_BASE')): // set by 404.php for wrong addresses inside a folder ?>
    <base href="<?= e(PAWRANK_BASE) ?>">
<?php endif; ?>
    <link rel="icon" href="assets/rosette.svg" type="image/svg+xml">
    <link rel="preload" href="assets/fonts/big-shoulders-display-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/public-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('assets/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/stage.css')) ?>">
    <?php // Flags that scripting is on, so content is only hidden for an entrance when a script can show it again. ?>
        <script>document.documentElement.classList.add('js')</script>
    <script src="<?= e(asset('assets/motion.js')) ?>" defer></script>
    <?php foreach ($pageScripts ?? [] as $navSrc): ?>
        <script src="<?= e(asset($navSrc)) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body class="on-stage">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="wrap"><div class="bar">
        <a class="brand" href="index.php" translate="no">
            <img src="assets/rosette.svg" alt="" width="20" height="25">PawRank
        </a>
        <nav class="site-nav" aria-label="Main">
            <a class="nav-link" href="index.php"<?= $navCurrent('index.php') ?>>Leaderboard</a>
            <a class="nav-link" href="search.php"<?= $navCurrent('search.php') ?>>Search</a>
            <?php if ($navUser !== null): ?>
                <?php [$navHome, $navLabel] = role_home($_SESSION['role'] ?? ''); ?>
                <?php if ($navHome !== 'index.php'): ?>
                    <a class="nav-link" href="<?= e($navHome) ?>"<?= $navCurrent($navHome) ?>><?= e($navLabel) ?></a>
                <?php endif; ?>
                <form class="account" method="post" action="logout.php">
                    <span class="who">Signed in as <strong><?= e($navUser) ?></strong></span>
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <button class="nav-link" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="nav-link" href="login.php"<?= $navCurrent('login.php') ?>>Sign in</a>
            <?php endif; ?>
        </nav>
    </div></div>
</header>
<div id="main">
