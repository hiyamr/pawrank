<?php
declare(strict_types=1);

// Website accounts. These live in their own `users` table and have nothing
// to do with the dog owners in the supplied show data.

// Create the accounts table on first use, so no extra setup step is needed.
function ensure_users_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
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
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:u, :h)');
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
