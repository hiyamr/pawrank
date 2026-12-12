<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/results.php';
require __DIR__ . '/includes/presentation.php';

$account = require_role('owner');
$ownerId = $account['owner_id'] === null ? null : (int) $account['owner_id'];

$owner = null;
if ($ownerId !== null) {
    $stmt = db()->prepare('SELECT name, email FROM owners WHERE id = :id');
    $stmt->execute([':id' => $ownerId]);
    $owner = $stmt->fetch() ?: null;
}
$breedList = breeds(db());
$errors = [];
$name = '';
$breedId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $owner !== null) {
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $breedId = is_string($_POST['breed'] ?? null) ? $_POST['breed'] : '';

    if (!csrf_valid()) {
        $errors['form'] = 'This form expired. Try again.';
    } else {
        if (!preg_match("/\\A[A-Za-z][A-Za-z '\\-]{0,39}\\z/", $name)) {
            $errors['name'] = 'Use 1 to 40 letters, spaces, hyphens or apostrophes, starting with a letter.';
        }
        if (!ctype_digit($breedId) || !isset($breedList[(int) $breedId])) {
            $errors['breed'] = 'Choose a breed from the list.';
        }
        if ($errors === []) {
            $stmt = db()->prepare('INSERT INTO dogs (name, breed_id, owner_id) VALUES (:name, :breed, :owner)');
            $stmt->execute([':name' => $name, ':breed' => (int) $breedId, ':owner' => $ownerId]);
            redirect_with('my-dogs.php', $name . ' is registered. They will appear in the results once they have entered a competition.');
        }
    }
}

$dogs = [];
if ($owner !== null) {
    $stmt = db()->prepare(
        'SELECT d.id, d.name, b.name AS breed, COUNT(DISTINCT e.competition_id) AS competitions, AVG(e.score) AS average
           FROM dogs d
           JOIN breeds b ON b.id = d.breed_id
           LEFT JOIN entries e ON e.dog_id = d.id
          WHERE d.owner_id = :owner
          GROUP BY d.id, d.name, b.name
          ORDER BY d.name, d.id'
    );
    $stmt->execute([':owner' => $ownerId]);
    $dogs = $stmt->fetchAll();
}

$notice = take_flash();
$title = 'My dogs';
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page manage-page">
    <h1>My dogs</h1>
    <?php if ($owner === null): ?>
        <p class="lead">This account is not linked to an owner in the show yet. An admin can link it from the admin page.</p>
    <?php else: ?>
        <p class="lead">Signed in for <?= e($owner['name']) ?>. Dogs need entries in two different competitions to join the top ten.</p>
        <?php if ($notice !== null): ?>
            <p class="notice" role="status"><?= e($notice) ?></p>
        <?php endif; ?>

        <div class="table-scroll">
            <table class="manage-table">
                <thead>
                    <tr><th scope="col">Dog</th><th scope="col">Breed</th><th scope="col" class="num">Competitions</th><th scope="col" class="num">Average score</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dogs as $dog): ?>
                        <tr>
                            <th scope="row"><span class="dog-name"><?= dog_img($dog['breed']) ?><?= e($dog['name']) ?></span></th>
                            <td><?= e($dog['breed']) ?></td>
                            <td class="num"><?= (int) $dog['competitions'] ?></td>
                            <td class="num"><?= $dog['average'] === null ? '–' : score($dog['average']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2>Register a new dog</h2>
        <?php if (isset($errors['form'])): ?>
            <p class="alert" role="alert"><?= e($errors['form']) ?></p>
        <?php endif; ?>
        <form class="manage-form" method="post" action="my-dogs.php">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?= form_field('name', 'Dog\'s name', 'text', 'maxlength="40" autocomplete="off"', $name, null, $errors['name'] ?? null) ?>
            <div class="field<?= isset($errors['breed']) ? ' has-error' : '' ?>">
                <label for="breed">Breed</label>
                <select id="breed" name="breed" required<?= isset($errors['breed']) ? ' aria-invalid="true" aria-describedby="breed-error"' : '' ?>>
                    <option value="">Choose a breed</option>
                    <?php foreach ($breedList as $id => $breedName): ?>
                        <option value="<?= (int) $id ?>"<?= (string) $id === $breedId ? ' selected' : '' ?>><?= e($breedName) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['breed'])): ?>
                    <p class="field-error" id="breed-error"><?= e($errors['breed']) ?></p>
                <?php endif; ?>
            </div>
            <button class="button button--main" type="submit">Register dog</button>
        </form>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
