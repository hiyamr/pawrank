<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/auth.php';

$account = require_role('judge');
$judgeId = $account['judge_id'] === null ? null : (int) $account['judge_id'];

// The competitions this judge is chief judge of, by id.
$competitions = [];
$judgeName = null;
if ($judgeId !== null) {
    $stmt = db()->prepare('SELECT name FROM judges WHERE id = :id');
    $stmt->execute([':id' => $judgeId]);
    $judgeName = $stmt->fetchColumn() ?: null;

    $stmt = db()->prepare(
        'SELECT c.id, ev.description AS event, c.day, c.amOrPm, COUNT(e.id) AS entries
           FROM competitions c
           JOIN events ev ON ev.id = c.event_id
           LEFT JOIN entries e ON e.competition_id = c.id
          WHERE c.chief_judge_id = :judge
          GROUP BY c.id, ev.description, c.day, c.amOrPm
          ORDER BY c.id'
    );
    $stmt->execute([':judge' => $judgeId]);
    foreach ($stmt->fetchAll() as $row) {
        $competitions[(int) $row['id']] = $row;
    }
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entryId = is_string($_POST['entry'] ?? null) ? $_POST['entry'] : '';
    $score = is_string($_POST['score'] ?? null) ? trim($_POST['score']) : '';

    if (!csrf_valid()) {
        $error = 'This form expired. Try again.';
    } elseif (!ctype_digit($entryId) || !preg_match('/\A(?:[0-9]|10)\z/', $score)) {
        $error = 'A score is a whole number from 0 to 10.';
    } else {
        // Only entries in this judge's own competitions can be scored.
        $stmt = db()->prepare(
            'SELECT e.competition_id, d.name FROM entries e
               JOIN dogs d ON d.id = e.dog_id
               JOIN competitions c ON c.id = e.competition_id
              WHERE e.id = :entry AND c.chief_judge_id = :judge'
        );
        $stmt->execute([':entry' => (int) $entryId, ':judge' => $judgeId ?? 0]);
        $entry = $stmt->fetch();
        if ($entry === false) {
            $error = 'That entry is not in one of your competitions.';
        } else {
            $stmt = db()->prepare('UPDATE entries SET score = :score WHERE id = :entry');
            $stmt->execute([':score' => (int) $score, ':entry' => (int) $entryId]);
            redirect_with('judging.php?competition=' . (int) $entry['competition_id'], $entry['name'] . ' now has a score of ' . (int) $score . '.');
        }
    }
}

$selected = $_GET['competition'] ?? $_POST['competition'] ?? null;
$selected = is_string($selected) && ctype_digit($selected) && isset($competitions[(int) $selected]) ? (int) $selected : (array_key_first($competitions) ?? null);

$entries = [];
if ($selected !== null) {
    $stmt = db()->prepare(
        'SELECT e.id, e.score, d.name AS dog, b.name AS breed, o.name AS owner
           FROM entries e
           JOIN dogs d ON d.id = e.dog_id
           JOIN breeds b ON b.id = d.breed_id
           JOIN owners o ON o.id = d.owner_id
          WHERE e.competition_id = :competition
          ORDER BY d.name, e.id'
    );
    $stmt->execute([':competition' => $selected]);
    $entries = $stmt->fetchAll();
}

$notice = take_flash();
$title = 'Judging';
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page manage-page">
    <h1>Judging</h1>
    <?php if ($judgeName === null): ?>
        <p class="lead">This account is not linked to a judge yet. An admin can link it from the admin page.</p>
    <?php elseif ($competitions === []): ?>
        <p class="lead"><?= e($judgeName) ?> is not chief judge of any competition.</p>
    <?php else: ?>
        <p class="lead">Signed in as <?= e($judgeName) ?>. Scores you save update the leaderboard straight away.</p>
        <?php if ($notice !== null): ?>
            <p class="notice" role="status"><?= e($notice) ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="alert" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <nav class="chips" aria-label="Your competitions">
            <?php foreach ($competitions as $id => $c): ?>
                <a class="chip<?= $id === $selected ? ' chip--on' : '' ?>" href="judging.php?competition=<?= $id ?>"<?= $id === $selected ? ' aria-current="page"' : '' ?>>
                    <?= e($c['event']) ?>, <?= e($c['day']) ?> <?= e($c['amOrPm']) ?> (<?= (int) $c['entries'] ?>)
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($entries === []): ?>
            <p class="empty">No dogs have entered this competition.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table class="manage-table">
                    <thead>
                        <tr><th scope="col">Dog</th><th scope="col">Breed</th><th scope="col">Owner</th><th scope="col" class="num">Score (0 to 10)</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entries as $entry): ?>
                            <tr>
                                <th scope="row"><?= e($entry['dog']) ?></th>
                                <td><?= e($entry['breed']) ?></td>
                                <td><?= e($entry['owner']) ?></td>
                                <td class="num">
                                    <form class="inline-form" method="post" action="judging.php">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="entry" value="<?= (int) $entry['id'] ?>">
                                        <input type="hidden" name="competition" value="<?= $selected ?>">
                                        <label class="vh" for="score-<?= (int) $entry['id'] ?>">Score for <?= e($entry['dog']) ?></label>
                                        <input id="score-<?= (int) $entry['id'] ?>" name="score" type="number" min="0" max="10" step="1" value="<?= (int) $entry['score'] ?>" required>
                                        <button class="button button--quiet" type="submit">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
