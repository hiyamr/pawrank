<?php
// The top-ten table. Expects $dogs (non-empty).
// Explicit roles keep it a table for screen readers when small screens lay rows out as a list.
// --i (row index) staggers the rows' entrance in the stylesheet.
?>
<div class="table-scroll">
    <table role="table" aria-labelledby="ranking-heading">
        <thead role="rowgroup">
            <tr role="row">
                <th role="columnheader" scope="col" class="col-rank">Rank</th>
                <th role="columnheader" scope="col" class="col-dog">Dog</th>
                <th role="columnheader" scope="col" class="col-breed">Breed</th>
                <th role="columnheader" scope="col" class="col-score">Average score</th>
                <th role="columnheader" scope="col" class="col-owner">Owner</th>
                <th role="columnheader" scope="col" class="col-email">Email</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            <?php foreach ($dogs as $i => $dog): ?>
                <tr role="row" class="reveal" style="--i: <?= $i ?>">
                    <td role="cell" class="col-rank"><?= rank_badge($i + 1) ?></td>
                    <th role="rowheader" scope="row" class="col-dog"><?= e($dog['dog']) ?></th>
                    <td role="cell" class="col-breed"><?= e($dog['breed']) ?></td>
                    <td role="cell" class="col-score"><?= score($dog['average']) ?></td>
                    <td role="cell" class="col-owner" data-label="Owner"><a class="owner-link" href="owner.php?id=<?= (int) $dog['owner_id'] ?>"><?= e($dog['owner']) ?></a></td>
                    <td role="cell" class="col-email" data-label="Email"><a class="email-link" href="<?= e(mailto($dog['email'])) ?>"><?= e($dog['email']) ?></a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
