<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/results.php';

$id = $_GET['id'] ?? null;

if ($id === null || $id === '') {
    render_message(400, 'No owner selected', 'Choose an owner from the leaderboard to see their contact details.');
}
// One positive whole number only: no signs, spaces, decimals or arrays.
if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,17}\z/', $id)) {
    render_message(400, 'That owner link is not valid', 'An owner ID is a single positive whole number, such as owner.php?id=12.');
}

$stmt = db()->prepare('SELECT name, email, address, phone FROM owners WHERE id = :id');
$stmt->execute([':id' => $id]);
$owner = $stmt->fetch();

if ($owner === false) {
    render_message(404, 'Owner not found', 'No owner is registered with ID ' . $id . '. Pick one from the leaderboard instead.');
}

$title = $owner['name'];
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page">
    <p><a class="back" href="index.php">Back to the leaderboard</a></p>
    <article class="profile">
        <header class="profile-head">
            <h1><?= e($owner['name']) ?></h1>
            <p>Owner at Poppleton Dog Show</p>
        </header>
        <dl class="details">
            <div>
                <dt>Email</dt>
                <dd><a href="<?= e(mailto($owner['email'])) ?>"><?= e($owner['email']) ?></a></dd>
            </div>
            <div>
                <dt>Phone</dt>
                <dd><?= e(phone($owner['phone'])) ?></dd>
            </div>
            <div>
                <dt>Address</dt>
                <dd><address><?= nl2br(e($owner['address'])) ?></address></dd>
            </div>
        </dl>
        <p class="profile-actions">
            <a class="button" href="<?= e(mailto($owner['email'])) ?>">Email <?= e($owner['name']) ?></a>
        </p>
    </article>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
