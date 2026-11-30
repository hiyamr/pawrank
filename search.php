<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/results.php';
require __DIR__ . '/includes/presentation.php';

const SEARCH_MAX = 50;   // characters
const PAGE_SIZE = 25;

// Sort choices as the visitor sees them: key => label. Keys must exist in DOG_SORTS.
const SORT_LABELS = [
    'name' => 'Name, A to Z',
    'name_desc' => 'Name, Z to A',
    'score' => 'Highest score',
    'score_asc' => 'Lowest score',
    'entered' => 'Most competitions',
    'entered_asc' => 'Fewest competitions',
    'breed' => 'Breed, A to Z',
    'breed_desc' => 'Breed, Z to A',
    'owner' => 'Owner, A to Z',
    'owner_desc' => 'Owner, Z to A',
];

// Table columns: class => [heading, sort used on first click, sort used on second click, direction of the first].
const COLUMNS = [
    'col-dog' => ['Dog', 'name', 'name_desc', 'ascending'],
    'col-breed' => ['Breed', 'breed', 'breed_desc', 'ascending'],
    'col-entered' => ['Competitions', 'entered', 'entered_asc', 'descending'],
    'col-score' => ['Average score', 'score', 'score_asc', 'descending'],
    'col-owner' => ['Owner', 'owner', 'owner_desc', 'ascending'],
    'col-email' => ['Email', null, null, null],
];

// Read the request. Everything arrives by GET, so any view can be bookmarked or shared.
// Each value is checked against what the page offers; anything else falls back to the default.
$text = fn(string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';

$breedList = breeds(db());
$error = null;

$term = $text('q');
if (mb_strlen($term) > SEARCH_MAX) {
    $error = 'Keep the search to ' . SEARCH_MAX . ' characters or fewer. The list is not filtered by name.';
    $term = '';
}

$breedIds = [];
foreach ((array) ($_GET['breed'] ?? []) as $value) {
    if (is_string($value) && ctype_digit($value) && isset($breedList[(int) $value])) {
        $breedIds[] = (int) $value;
    }
}
$breedIds = array_values(array_unique($breedIds));

$status = isset(DOG_STATUSES[$text('status')]) ? $text('status') : 'all';
$min = is_numeric($text('min')) ? round(min(10, max(0, (float) $text('min'))) * 2) / 2 : 0.0;   // 0 to 10 in halves
$sort = isset(SORT_LABELS[$text('sort')]) ? $text('sort') : 'name';

$filters = ['term' => $term, 'breeds' => $breedIds, 'status' => $status, 'min' => $min];

$total = count_dogs(db(), $filters);
$pages = max(1, (int) ceil($total / PAGE_SIZE));
$page = ctype_digit($text('page')) ? min($pages, max(1, (int) $text('page'))) : 1;
$dogs = $total > 0 ? search_dogs(db(), $filters, $sort, PAGE_SIZE, ($page - 1) * PAGE_SIZE) : [];
$facets = dog_facets(db(), $filters);

// Address of this view with some values changed; defaults are left out to keep it short.
$link = function (array $change) use ($term, $breedIds, $status, $min, $sort): string {
    $defaults = ['q' => '', 'breed' => [], 'status' => 'all', 'min' => 0.0, 'sort' => 'name', 'page' => 1];
    $query = array_merge(['q' => $term, 'breed' => $breedIds, 'status' => $status, 'min' => $min, 'sort' => $sort, 'page' => 1], $change);
    $query = array_filter($query, fn($value, $key) => $value !== $defaults[$key], ARRAY_FILTER_USE_BOTH);
    return 'search.php' . ($query !== [] ? '?' . http_build_query($query) : '');
};

// One removable chip per active filter.
$chips = [];
if ($term !== '') {
    $chips[] = ['“' . $term . '”', $link(['q' => ''])];
}
if ($status !== 'all') {
    $chips[] = [DOG_STATUSES[$status][0], $link(['status' => 'all'])];
}
if ($min > 0) {
    $chips[] = ['Score ' . rtrim(rtrim(number_format($min, 1), '0'), '.') . ' or higher', $link(['min' => 0.0])];
}
foreach ($breedIds as $id) {
    $chips[] = [$breedList[$id], $link(['breed' => array_values(array_diff($breedIds, [$id]))])];
}

$heading = number_format($total) . ' ' . ($total === 1 ? 'dog' : 'dogs');
if ($chips === []) {
    $heading = 'All ' . $heading;
}
$minLabel = $min > 0 ? rtrim(rtrim(number_format($min, 1), '0'), '.') . ' or higher' : 'Any score';

$cross = '<svg aria-hidden="true" viewBox="0 0 12 12" width="12" height="12"><path d="M2 2l8 8M10 2l-8 8" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';

$title = $term !== '' ? 'Search: ' . $term : 'Search dogs';
$pageScripts = ['assets/search.js'];
require __DIR__ . '/includes/header.php';
?>
<main class="wrap page finder-page">
    <h1>Search dogs</h1>

    <div class="finder" id="finder">
        <form class="filters" id="filters" method="get" action="search.php" role="search" aria-label="Find dogs">
            <div class="filters-search">
                <label for="q">Dog name or breed</label>
                <div class="q-wrap">
                    <svg aria-hidden="true" viewBox="0 0 16 16" width="16" height="16"><circle cx="7" cy="7" r="4.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10.5 10.5 14 14" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <input id="q" name="q" type="search" value="<?= e($term) ?>" maxlength="<?= SEARCH_MAX ?>" autocomplete="off" spellcheck="false" enterkeyhint="search" placeholder="Emily, Boxer…"
                           <?= $error !== null ? 'aria-invalid="true" aria-describedby="q-error"' : '' ?>>
                    <kbd class="js-only" title="Press / to jump to search">/</kbd>
                </div>
                <?php if ($error !== null): ?>
                    <p class="field-error" id="q-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>
            </div>

            <details class="filters-more" open>
                <summary>Filters<?php if ($chips !== []): ?> <span class="filters-count"><?= count($chips) ?></span><?php endif; ?></summary>

                <fieldset class="facet">
                    <legend>Show</legend>
                    <?php foreach (DOG_STATUSES as $key => [$label]): $n = $facets['status'][$key]; ?>
                        <label class="opt<?= $n === 0 && $status !== $key ? ' opt--empty' : '' ?>">
                            <input type="radio" name="status" value="<?= $key ?>"<?= $status === $key ? ' checked' : '' ?>>
                            <span class="opt-name"><?= e($label) ?></span>
                            <span class="opt-count" data-facet="status-<?= $key ?>"><?= $n ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="facet">
                    <legend><label for="min">Average score</label></legend>
                    <div class="range">
                        <input id="min" name="min" type="range" min="0" max="10" step="0.5" value="<?= $min ?>" aria-describedby="min-out">
                        <output id="min-out" for="min"><?= e($minLabel) ?></output>
                    </div>
                </fieldset>

                <fieldset class="facet facet-breeds">
                    <legend>Breed</legend>
                    <div class="opt-list">
                        <?php foreach ($breedList as $id => $name): $n = $facets['breeds'][$id] ?? 0; $on = in_array((int) $id, $breedIds, true); ?>
                            <label class="opt<?= $n === 0 && !$on ? ' opt--empty' : '' ?>">
                                <input type="checkbox" name="breed[]" value="<?= (int) $id ?>"<?= $on ? ' checked' : '' ?>>
                                <span class="opt-name"><?= e($name) ?></span>
                                <span class="opt-count" data-facet="breed-<?= (int) $id ?>"><?= $n ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </details>

            <div class="filters-actions">
                <?php // With scripting on, results update as you type and tick, so this button is only needed without it. ?>
                <button class="button no-js-only" type="submit">Apply filters</button>
                <?php // On small screens the results sit below the panel, so offer a way down to them. ?>
                <a class="button button--quiet filters-jump js-only" href="#results">Show <?= number_format($total) ?> <?= $total === 1 ? 'dog' : 'dogs' ?></a>
                <?php if ($chips !== [] || $sort !== 'name'): ?>
                    <a class="reset" href="search.php" data-live>Clear all</a>
                <?php endif; ?>
            </div>
        </form>

        <section class="results" id="results" aria-labelledby="results-heading">
            <div class="results-bar">
                <h2 id="results-heading" role="status" tabindex="-1"><?= e($heading) ?></h2>
                <label class="sort-pick">
                    <span>Sort</span>
                    <select name="sort" form="filters">
                        <?php foreach (SORT_LABELS as $key => $label): ?>
                            <option value="<?= $key ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <?php if ($chips !== []): ?>
                <ul class="chips" aria-label="Active filters">
                    <?php foreach ($chips as [$label, $href]): ?>
                        <li><a class="chip" href="<?= e($href) ?>" data-live aria-label="Remove filter: <?= e($label) ?>"><?= e($label) ?><?= $cross ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($dogs === []): ?>
                <p class="empty">No dog fits these filters. Check the spelling, loosen a filter, or <a href="search.php" data-live>clear them all</a> to see every dog.</p>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="search-table" role="table" aria-labelledby="results-heading">
                        <thead role="rowgroup">
                            <tr role="row">
                                <?php foreach (COLUMNS as $class => [$label, $first, $second, $direction]): ?>
                                    <?php if ($first === null): ?>
                                        <th role="columnheader" scope="col" class="<?= $class ?>"><?= e($label) ?></th>
                                    <?php else:
                                        $active = $sort === $first || $sort === $second;
                                        $ariaSort = !$active ? 'none' : ($sort === $first ? $direction : ($direction === 'ascending' ? 'descending' : 'ascending'));
                                        ?>
                                        <th role="columnheader" scope="col" class="<?= $class ?>" aria-sort="<?= $ariaSort ?>">
                                            <a class="sort-link" href="<?= e($link(['sort' => $sort === $first ? $second : $first])) ?>" data-live><?= e($label) ?><span class="sort-arrow" aria-hidden="true"></span></a>
                                        </th>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            <?php foreach ($dogs as $dog): ?>
                                <tr role="row">
                                    <th role="rowheader" scope="row" class="col-dog"><span class="dog-name"><?= dog_img($dog['breed']) ?><?= e($dog['dog']) ?></span></th>
                                    <td role="cell" class="col-breed"><?= e($dog['breed']) ?></td>
                                    <td role="cell" class="col-entered" data-label="Entered"><?php if ((int) $dog['competitions'] === 0): ?><span class="dash" aria-hidden="true"></span><span class="vh">None</span><?php else: ?><?= (int) $dog['competitions'] ?><?php endif; ?></td>
                                    <td role="cell" class="col-score"><?php if ($dog['average'] === null): ?><span class="dash" aria-hidden="true"></span><span class="vh">No score</span><?php else: ?><?= score($dog['average']) ?><?php endif; ?></td>
                                    <td role="cell" class="col-owner" data-label="Owner"><a class="owner-link" href="owner.php?id=<?= (int) $dog['owner_id'] ?>"><?= e($dog['owner']) ?></a></td>
                                    <td role="cell" class="col-email" data-label="Email"><a class="email-link" href="<?= e(mailto($dog['email'])) ?>"><?= e($dog['email']) ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <nav class="pager" aria-label="Result pages">
                    <?php if ($page > 1): ?>
                        <a class="button button--quiet" href="<?= e($link(['page' => $page - 1])) ?>" rel="prev" data-live>Previous</a>
                    <?php endif; ?>
                    <span><?= number_format(($page - 1) * PAGE_SIZE + 1) ?> to <?= number_format(($page - 1) * PAGE_SIZE + count($dogs)) ?> of <?= number_format($total) ?><?php if ($pages > 1): ?>, page <?= $page ?> of <?= $pages ?><?php endif; ?></span>
                    <?php if ($page < $pages): ?>
                        <a class="button button--quiet" href="<?= e($link(['page' => $page + 1])) ?>" rel="next" data-live>Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
