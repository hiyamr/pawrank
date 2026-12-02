<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/results.php';
require __DIR__ . '/includes/presentation.php';

$counts = welcome_counts(db());
$dogs = top_dogs(db());

// The stage shows the first three rows of the ranking, so it follows the data.
$podium = count($dogs) >= 3 ? array_slice($dogs, 0, 3) : [];

$title = 'Poppleton Dog Show';
require __DIR__ . '/includes/header.php';
?>
<main class="night">
    <section class="stage" aria-labelledby="stage-heading">
        <header class="wrap bill">
            <h1 id="stage-heading">Poppleton Dog Show</h1>
            <p class="welcome">Welcome to Poppleton Dog Show! This year <strong><?= $counts['owners'] ?></strong> owners entered <strong><?= $counts['dogs'] ?></strong> dogs in <strong><?= $counts['events'] ?></strong> events!</p>
        </header>

        <?php if ($podium !== []): ?>
            <div class="scene reveal">
                <h2 class="vh">The top three</h2>
                <ol class="wrap acts">
                    <?php foreach ($podium as $i => $dog): ?>
                        <li class="act act-<?= $i + 1 ?>">
                            <span class="beam" aria-hidden="true"></span>
                            <?php if ($i === 0): // shown only during the build-up before the winner appears ?>
                                <p class="teaser" aria-hidden="true">And the winner is</p>
                            <?php endif; ?>
                            <div class="act-text">
                                <?php if ($i === 0): ?><em class="winner-tag">The winner</em><?php endif; ?>
                                <strong><?= e($dog['dog']) ?></strong>
                                <span><?= e($dog['breed']) ?></span>
                                <b><?= score($dog['average']) ?></b>
                            </div>
                                                        <?= dog_inline($dog['breed']) ?>
                            <?php if ($i === 0): // the winner's barks, popping up around it once it has been announced ?>
                                <span class="barks" aria-hidden="true"><i>Woof!</i><i>Arf!</i><i>Woof woof!</i><i>Ruff!</i></span>
                            <?php endif; ?>
                            <span class="riser" aria-hidden="true"></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php // 18 pieces of confetti. The sums spread them out and stagger them, so they look scattered without random numbers. ?>
                <div class="confetti" aria-hidden="true">
                    <?php foreach (range(0, 17) as $k): ?>
                        <i style="--x: <?= 30 + ($k * 37) % 40 ?>; --w: <?= ($k * 53) % 600 ?>ms; --d: <?= 1500 + ($k * 211) % 1100 ?>ms; --c: <?= ['#c9283a', '#3f74d1', '#e2ae1c', '#2b7a4b', '#f6f1e6'][$k % 5] ?>; --r: <?= 200 + ($k * 97) % 500 ?>deg"></i>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <div class="boards" aria-hidden="true">
        <?php if ($podium !== []): // a pool of light under each spotlight ?>
            <div class="wrap pools"><i></i><i></i><i></i></div>
        <?php endif; ?>
    </div>
    <div class="pit">
        <?php if ($podium !== []): ?>
            <div class="wrap apron reveal" aria-hidden="true">
                <?php foreach ([2, 1, 3] as $place): ?>
                    <?= rank_badge($place) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="wrap ranking" aria-labelledby="ranking-heading">
            <div class="ranking-head">
                <h2 id="ranking-heading">Top ten dogs</h2>
            </div>
            <?php if ($dogs === []): ?>
                <p class="empty">No dog has entered more than one competition yet, so there is no ranking to show.</p>
            <?php else: ?>
                <?php require __DIR__ . '/includes/results_table.php'; ?>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php
$ownStage = true;
require __DIR__ . '/includes/footer.php';
?>
