<?php
declare(strict_types=1);

// Website accounts. These live in their own `users` table, apart from the show data.
// Each account has a role: an owner manages their own dogs, a judge scores the competitions
// they judge, and an admin manages accounts. Owner and judge accounts point at a row in
// `owners` or `judges`.

const ROLES = ['owner' => 'Owner', 'judge' => 'Judge', 'admin' => 'Admin'];

// One account per role for trying the site out; their passwords are given in the report.
// The judge is Yasmine Miller (judge 25) and the owner is Dominic Stewart (owner 1).
const DEMO_ACCOUNTS = [
    ['demo_admin', 'admin', null, null, '$2y$10$jVw.7NnHtATRncLl/pgFu.ff3NrKH7Mnva7JHS3/4FRi9e1hlmOUK'],
    ['demo_judge', 'judge', null, 25, '$2y$10$wKzDV1No1nUn26QbwDy77OEigF0A6ol/NifZuD/aXgUi/WiIixbKu'],
    ['demo_owner', 'owner', 1, null, '$2y$10$dOYPTvute/ccBPyrC4c/guo3yN.RhlbrfBNaxd3RlR0bOkg1Yl62u'],
];

// Create the accounts table on first use, add the role columns to a table made before roles
// existed, and add any missing demo accounts, so no setup step is needed.
function ensure_users_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(10) NOT NULL DEFAULT \'owner\',
            owner_id BIGINT UNSIGNED NULL,
            judge_id BIGINT UNSIGNED NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $have = $pdo->query(
        "SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users'"
    )->fetchAll(PDO::FETCH_COLUMN);
    $columns = [
        'role' => "ADD COLUMN role VARCHAR(10) NOT NULL DEFAULT 'owner'",
        'owner_id' => 'ADD COLUMN owner_id BIGINT UNSIGNED NULL',
        'judge_id' => 'ADD COLUMN judge_id BIGINT UNSIGNED NULL',
    ];
    foreach ($columns as $name => $sql) {
        if (!in_array($name, array_map('strtolower', $have), true)) {
            $pdo->exec("ALTER TABLE users $sql");
        }
    }
    $seed = $pdo->prepare(
        'INSERT IGNORE INTO users (username, password_hash, role, owner_id, judge_id) VALUES (:u, :h, :r, :o, :j)'
    );
    foreach (DEMO_ACCOUNTS as [$username, $role, $ownerId, $judgeId, $hash]) {
        $seed->execute([':u' => $username, ':h' => $hash, ':r' => $role, ':o' => $ownerId, ':j' => $judgeId]);
    }
}

// The signed-in account, read fresh from the database so a role change applies at once.
function current_account(): ?array
{
    if (current_user() === null) {
        return null;
    }
    ensure_users_table(db());
    $stmt = db()->prepare('SELECT id, username, role, owner_id, judge_id FROM users WHERE username = :u');
    $stmt->execute([':u' => current_user()]);
    $account = $stmt->fetch() ?: null;
    // Keep the header's link in step if an admin changed this account's role.
    $_SESSION['role'] = $account['role'] ?? null;
    return $account;
}

// Stop the page unless someone with this role is signed in. Returns their account.
function require_role(string $role): array
{
    $account = current_account();
    if ($account === null) {
        header('Location: login.php');
        exit;
    }
    if ($account['role'] !== $role) {
        render_message(403, 'Not available to your account', 'This page is for ' . strtolower(ROLES[$role]) . ' accounts. You are signed in as ' . strtolower(ROLES[$account['role']] ?? $account['role']) . '.');
    }
    return $account;
}

// Set a one-off message for the next page, then send the browser there (post, redirect, get).
function redirect_with(string $location, string $message): never
{
    $_SESSION['flash'] = $message;
    header('Location: ' . $location);
    exit;
}

// Take the one-off message, if there is one.
function take_flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

// Checks a registration form. Returns field name => message, empty when the form is valid.
function registration_errors(string $username, string $password, string $confirm): array
{
    $errors = [];
    if (!preg_match('/\A[A-Za-z0-9_]{3,30}\z/', $username)) {
        $errors['username'] = 'Use 3 to 30 letters, numbers or underscores, with no spaces.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    } elseif (strlen($password) > 72) {
        // bcrypt ignores anything past 72 bytes, so refuse rather than silently truncate.
        $errors['password'] = 'Use 72 characters or fewer.';
    } elseif ($password !== $confirm) {
        $errors['confirm'] = 'This does not match the password above. Type the same password in both boxes.';
    }
    return $errors;
}

// Store a new account. The unique key on username is the real duplicate check,
// so two simultaneous sign-ups cannot both win. Returns false when the username is taken.
function create_user(PDO $pdo, string $username, string $password): bool
{
    ensure_users_table($pdo);
    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (:u, :h, 'owner')");
    try {
        $stmt->execute([':u' => $username, ':h' => password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return false;
        }
        throw $e;
    }
    return true;
}

// One labelled form field with an optional hint and error, wired up for screen readers.
function form_field(string $name, string $label, string $type, string $attrs, string $value = '', ?string $hint = null, ?string $error = null): string
{
    $describedBy = trim(($hint !== null ? "$name-hint " : '') . ($error !== null ? "$name-error" : ''));
    return '<div class="field' . ($error !== null ? ' has-error' : '') . '">'
        . '<label for="' . $name . '">' . e($label) . '</label>'
        . ($hint !== null ? '<p class="hint" id="' . $name . '-hint">' . e($hint) . '</p>' : '')
        . '<input id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . e($value) . '" ' . $attrs
        . ($describedBy !== '' ? ' aria-describedby="' . $describedBy . '"' : '')
        . ($error !== null ? ' aria-invalid="true" autofocus' : '') . ' required>'
        . ($error !== null ? '<p class="field-error" id="' . $name . '-error">' . e($error) . '</p>' : '')
        . '</div>';
}
