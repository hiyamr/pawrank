<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/results.php';

$counts = welcome_counts(db());
$title = 'Poppleton Dog Show';
require __DIR__ . '/includes/header.php';
?>
<main>
    <h1>Poppleton Dog Show</h1>
    <p class="welcome">Welcome to Poppleton Dog Show! This year <strong><?= $counts['owners'] ?></strong> owners entered <strong><?= $counts['dogs'] ?></strong> dogs in <strong><?= $counts['events'] ?></strong> events!</p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
