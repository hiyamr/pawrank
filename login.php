<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/greeters.php';

if (current_user() !== null) {
    header('Location: index.php');
    exit;
}

// Checked when the username is unknown, so a wrong username takes as long to refuse as a wrong password.
const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

$error = null;
$username = '';

// One-off confirmation left by register.php.
$notice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $error = 'This form expired. Enter your details again.';
    } else {
        $account = null;
        try {
            $stmt = db()->prepare('SELECT username, password_hash FROM users WHERE username = :username');
            $stmt->execute([':username' => $username]);
            $account = $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            // No users table yet means no account can match; anything else is a real fault.
            if ($e->getCode() !== '42S02') {
                throw $e;
            }
        }

        if (password_verify($password, $account['password_hash'] ?? DUMMY_HASH) && $account !== null) {
            session_regenerate_id(true);
            $_SESSION['user'] = $account['username'];
            unset($_SESSION['csrf']);
            header('Location: index.php');
            exit;
        }
        $error = 'That username and password do not match. Check both and try again.';
    }
}

$title = 'Sign in';
$pageScripts = ['assets/auth.js'];
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page account-page">
    <div class="account-main">
    <h1>Sign in</h1>
    <?php if ($notice !== null): ?>
        <p class="notice" role="status"><?= e($notice) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="alert" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form class="card" method="post" action="login.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?= form_field('username', 'Username', 'text', 'autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="50"', $username) ?>
        <?= form_field('password', 'Password', 'password', 'autocomplete="current-password"') ?>
        <button class="button button--main" type="submit">Sign in</button>
    </form>
    <p class="switch">New to PawRank? <a href="register.php">Create account</a></p>
    </div>
    <?= greeters(5) ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
