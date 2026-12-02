<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/greeters.php';

if (current_user() !== null) {
    header('Location: index.php');
    exit;
}

$errors = [];
$formError = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    if (!csrf_valid()) {
        $formError = 'This form expired. Enter your details again.';
    } else {
        $errors = registration_errors($username, $password, $confirm);

        if ($errors === [] && !create_user(db(), $username, $password)) {
            $errors['username'] = 'That username is already taken. Choose a different one.';
        }

        if ($errors === []) {
            // Redirect so a refresh cannot resubmit; the used token is retired too.
            unset($_SESSION['csrf']);
            $_SESSION['flash'] = 'Account created. Sign in with your new username and password.';
            header('Location: login.php');
            exit;
        }
    }
}

$title = 'Create account';
$pageScripts = ['assets/auth.js'];
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page account-page">
    <div class="account-main">
    <h1>Create account</h1>
    <?php if ($formError !== null): ?>
        <p class="alert" role="alert"><?= e($formError) ?></p>
    <?php elseif ($errors !== []): ?>
        <p class="alert" role="alert">The account was not created. Fix the highlighted <?= count($errors) === 1 ? 'field' : 'fields' ?> and try again.</p>
    <?php endif; ?>
    <form class="card card--wide" method="post" action="register.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?= form_field('username', 'Username', 'text', 'autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="30" pattern="[A-Za-z0-9_]{3,30}"', $username, '3 to 30 letters, numbers or underscores.', $errors['username'] ?? null) ?>
        <?php // the two password boxes share a row when the screen is wide enough ?>
        <div class="field-row">
        <?= form_field('password', 'Password', 'password', 'autocomplete="new-password" minlength="8" maxlength="72"', '', 'At least 8 characters.', $errors['password'] ?? null) ?>
        <?= form_field('confirm', 'Confirm password', 'password', 'autocomplete="new-password" minlength="8" maxlength="72"', '', 'Type it again.', $errors['confirm'] ?? null) ?>
        </div>
        <button class="button button--main" type="submit">Create account</button>
    </form>
    <p class="switch">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
    <?= greeters(4) ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
