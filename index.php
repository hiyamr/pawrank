<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/results.php';

require __DIR__ . '/includes/presentation.php';

$counts = welcome_counts(db());
$dogs = top_dogs(db());
$title = 'Poppleton Dog Show';
require __DIR__ . '/includes/header.php';
?>
<main>
    <h1>Poppleton Dog Show</h1>
    <p class="welcome">Welcome to Poppleton Dog Show! This year <strong><?= $counts['owners'] ?></strong> owners entered <strong><?= $counts['dogs'] ?></strong> dogs in <strong><?= $counts['events'] ?></strong> events!</p>
    <section aria-labelledby="ranking-heading">
        <h2 id="ranking-heading">Top ten dogs</h2>
        <?php if ($dogs === []): ?>
            <p>No dog has entered more than one competition yet.</p>
        <?php else: ?>
            <?php require __DIR__ . '/includes/results_table.php'; ?>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
