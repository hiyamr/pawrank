<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';

$account = require_role('admin');

$owners = db()->query('SELECT id, name FROM owners ORDER BY name, id')->fetchAll(PDO::FETCH_KEY_PAIR);
$judges = db()->query('SELECT id, name FROM judges ORDER BY name, id')->fetchAll(PDO::FETCH_KEY_PAIR);

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = is_string($_POST['user'] ?? null) ? $_POST['user'] : '';
    $role = is_string($_POST['role'] ?? null) ? $_POST['role'] : '';
    $link = is_string($_POST['link'] ?? null) ? $_POST['link'] : '';

    if (!csrf_valid()) {
        $error = 'This form expired. Try again.';
    } elseif (!ctype_digit($userId) || !isset(ROLES[$role])) {
        $error = 'Choose a role from the list.';
    } elseif ((int) $userId === (int) $account['id'] && $role !== 'admin') {
        // Keeps at least one admin, so nobody locks themselves out.
        $error = 'You cannot take the admin role away from your own account.';
    } else {
        // An owner account points at an owner ("o:12"), a judge account at a judge ("j:25"); an admin at neither.
        // Owner and judge ids overlap, so the prefix says which table the number belongs to.
        $kind = substr($link, 0, 2);
        $number = substr($link, 2);
        $people = $role === 'owner' ? $owners : ($role === 'judge' ? $judges : []);
        $fits = ($role === 'owner' && $kind === 'o:') || ($role === 'judge' && $kind === 'j:');
        $linkId = $fits && ctype_digit($number) && isset($people[(int) $number]) ? (int) $number : null;
        if ($link !== '' && $role !== 'admin' && $linkId === null) {
            $error = 'Choose a ' . ($role === 'owner' ? 'show owner' : 'judge') . ' from the list.';
        } else {
            $stmt = db()->prepare('UPDATE users SET role = :role, owner_id = :owner, judge_id = :judge WHERE id = :id');
            $stmt->execute([
                ':role' => $role,
                ':owner' => $role === 'owner' ? $linkId : null,
                ':judge' => $role === 'judge' ? $linkId : null,
                ':id' => (int) $userId,
            ]);
            redirect_with('admin.php', 'Account updated.');
        }
    }
}

$users = db()->query('SELECT id, username, role, owner_id, judge_id FROM users ORDER BY username')->fetchAll();
$byRole = array_count_values(array_column($users, 'role'));

$notice = take_flash();
$title = 'Admin';
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page manage-page">
    <h1>Admin</h1>
    <p class="lead">
        <?= count($users) ?> accounts:
        <?= implode(', ', array_map(fn($key, $label) => ($byRole[$key] ?? 0) . ' ' . strtolower($label) . (($byRole[$key] ?? 0) === 1 ? '' : 's'), array_keys(ROLES), ROLES)) ?>.
        Choose an account's role and, for owners and judges, who they are in the show.
    </p>
    <?php if ($notice !== null): ?>
        <p class="notice" role="status"><?= e($notice) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="alert" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="table-scroll">
        <table class="manage-table">
            <thead>
                <tr><th scope="col">Account</th><th scope="col">Role</th><th scope="col">Show owner or judge</th><th scope="col"><span class="vh">Save</span></th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): $form = 'account-' . (int) $user['id']; ?>
                    <tr>
                        <th scope="row"><?= e($user['username']) ?><?= (int) $user['id'] === (int) $account['id'] ? ' (you)' : '' ?></th>
                        <td>
                            <label class="vh" for="<?= $form ?>-role">Role for <?= e($user['username']) ?></label>
                            <select id="<?= $form ?>-role" name="role" form="<?= $form ?>">
                                <?php foreach (ROLES as $key => $label): ?>
                                    <option value="<?= $key ?>"<?= $user['role'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <label class="vh" for="<?= $form ?>-link">Show owner or judge for <?= e($user['username']) ?></label>
                            <select id="<?= $form ?>-link" name="link" form="<?= $form ?>">
                                <option value="">None</option>
                                <optgroup label="Owners">
                                    <?php foreach ($owners as $id => $name): ?>
                                        <option value="o:<?= (int) $id ?>"<?= $user['role'] === 'owner' && (int) $user['owner_id'] === (int) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Judges">
                                    <?php foreach ($judges as $id => $name): ?>
                                        <option value="j:<?= (int) $id ?>"<?= $user['role'] === 'judge' && (int) $user['judge_id'] === (int) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </td>
                        <td>
                            <form id="<?= $form ?>" class="inline-form" method="post" action="admin.php">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user" value="<?= (int) $user['id'] ?>">
                                <button class="button button--quiet" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
