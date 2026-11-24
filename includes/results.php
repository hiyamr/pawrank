<?php
declare(strict_types=1);

// Live figures for the welcome sentence, counted from participation:
// only owners, dogs and event types that appear in at least one entry.
// Returns ['owners' => int, 'dogs' => int, 'events' => int].
function welcome_counts(PDO $pdo): array
{
    $row = $pdo->query(
        'SELECT COUNT(DISTINCT d.owner_id) AS owners,
                COUNT(DISTINCT e.dog_id)   AS dogs,
                COUNT(DISTINCT c.event_id) AS events
           FROM entries e
           JOIN dogs d         ON d.id = e.dog_id
           JOIN competitions c ON c.id = e.competition_id'
    )->fetch();

    return array_map('intval', $row);
}

// Top dogs by average score.
//
// Grouped by dog id because names repeat. A dog qualifies only if it entered
// more than one distinct competition; every score row (zeros and duplicate
// entries included) counts towards the average. Ties break on dog id.
function top_dogs(PDO $pdo, int $limit = 10): array
{
    $stmt = $pdo->prepare(
        'SELECT d.id, d.name AS dog, b.name AS breed, AVG(e.score) AS average,
                o.id AS owner_id, o.name AS owner, o.email
           FROM entries e
           JOIN dogs d   ON d.id = e.dog_id
           JOIN breeds b ON b.id = d.breed_id
           JOIN owners o ON o.id = d.owner_id
          GROUP BY d.id, d.name, b.name, o.id, o.name, o.email
         HAVING COUNT(DISTINCT e.competition_id) > 1
          ORDER BY AVG(e.score) DESC, d.id ASC
          LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

// Dog finder. It has its own queries, so the ranking above and its eligibility rule are
// untouched. Sort orders and status filters are fixed lists: the visitor picks a key and
// never supplies SQL.
//
// A set of filters is one array:
//   ['term' => string, 'breeds' => int[], 'status' => key of DOG_STATUSES, 'min' => float 0..10]

// key => ORDER BY. Dogs with no score always sort after scored ones; score ties break on dog id, as the leaderboard does.
const DOG_SORTS = [
    'name'         => 'd.name ASC, d.id ASC',
    'name_desc'    => 'd.name DESC, d.id ASC',
    'breed'        => 'b.name ASC, d.name ASC, d.id ASC',
    'breed_desc'   => 'b.name DESC, d.name ASC, d.id ASC',
    'entered'      => 'COUNT(DISTINCT e.competition_id) DESC, d.name ASC, d.id ASC',
    'entered_asc'  => 'COUNT(DISTINCT e.competition_id) ASC, d.name ASC, d.id ASC',
    'score'        => 'AVG(e.score) IS NULL, AVG(e.score) DESC, d.id ASC',
    'score_asc'    => 'AVG(e.score) IS NULL, AVG(e.score) ASC, d.id ASC',
    'owner'        => 'o.name ASC, d.name ASC, d.id ASC',
    'owner_desc'   => 'o.name DESC, d.name ASC, d.id ASC',
];

// key => [label, HAVING condition]. "ranked" is the same rule the leaderboard uses.
const DOG_STATUSES = [
    'all'     => ['All dogs', ''],
    'ranked'  => ['Qualifies for the ranking', 'COUNT(DISTINCT e.competition_id) > 1'],
    'entered' => ['Entered at least once', 'COUNT(e.id) > 0'],
    'none'    => ['Not entered', 'COUNT(e.id) = 0'],
];

const DOG_FILTER_DEFAULTS = ['term' => '', 'breeds' => [], 'status' => 'all', 'min' => 0.0];

// id => name for every breed, for the filter list.
function breeds(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM breeds ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
}

// The shared FROM / WHERE / GROUP BY / HAVING for a set of filters, with its bound values.
// Entries are LEFT JOINed so a dog that never competed is still found.
// Returns [the SQL, the values to bind].
function dog_search_parts(array $filters): array
{
    $f = $filters + DOG_FILTER_DEFAULTS;
    $where = [];
    $having = [];
    $params = [];

    if ($f['term'] !== '') {
        // The visitor's % and _ must match literally, not act as wildcards.
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $f['term']) . '%';
        $where[] = "(d.name LIKE :name ESCAPE '|' OR b.name LIKE :breed ESCAPE '|')";
        $params[':name'] = $like;
        $params[':breed'] = $like;
    }
    if ($f['breeds'] !== []) {
        $marks = [];
        foreach (array_values($f['breeds']) as $i => $id) {
            $marks[] = ":b$i";
            $params[":b$i"] = (int) $id;
        }
        $where[] = 'd.breed_id IN (' . implode(', ', $marks) . ')';
    }
    $statusRule = (DOG_STATUSES[$f['status']] ?? DOG_STATUSES['all'])[1];
    if ($statusRule !== '') {
        $having[] = $statusRule;
    }
    if ($f['min'] > 0) {
        $having[] = 'AVG(e.score) >= :min';
        $params[':min'] = (string) (float) $f['min'];
    }

    $sql = ' FROM dogs d
             JOIN breeds b ON b.id = d.breed_id
             JOIN owners o ON o.id = d.owner_id
             LEFT JOIN entries e ON e.dog_id = d.id'
        . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' GROUP BY d.id, d.name, d.breed_id, b.name, o.id, o.name, o.email'
        . ($having !== [] ? ' HAVING ' . implode(' AND ', $having) : '');

    return [$sql, $params];
}

function dog_search_run(PDO $pdo, string $sql, array $params): PDOStatement
{
    $stmt = $pdo->prepare($sql);
    foreach ($params as $name => $value) {
        $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();

    return $stmt;
}

// One page of dogs matching the filters. No filters lists every dog.
// Each row has dog, breed, owner, email, competitions entered and average (null if none).
function search_dogs(PDO $pdo, array $filters = [], string $sort = 'name', int $limit = 25, int $offset = 0): array
{
    [$sql, $params] = dog_search_parts($filters);
    $order = DOG_SORTS[$sort] ?? DOG_SORTS['name'];
    $params[':limit'] = $limit;
    $params[':offset'] = $offset;

    return dog_search_run(
        $pdo,
        'SELECT d.id, d.name AS dog, b.name AS breed,
                o.id AS owner_id, o.name AS owner, o.email,
                COUNT(DISTINCT e.competition_id) AS competitions, AVG(e.score) AS average'
        . $sql . " ORDER BY $order LIMIT :limit OFFSET :offset",
        $params
    )->fetchAll();
}

function count_dogs(PDO $pdo, array $filters = []): int
{
    [$sql, $params] = dog_search_parts($filters);

    return (int) dog_search_run($pdo, 'SELECT COUNT(*) FROM (SELECT d.id' . $sql . ') AS matches', $params)->fetchColumn();
}

// Counts shown beside each filter option: how many dogs you would get by picking it.
// Each group is counted with the other filters applied but its own left out,
// so the numbers stay useful while you narrow things down.
// Returns ['status' => [key => count], 'breeds' => [breed id => count]].
function dog_facets(PDO $pdo, array $filters = []): array
{
    [$sql, $params] = dog_search_parts(['status' => 'all'] + $filters);
    $row = dog_search_run(
        $pdo,
        'SELECT COUNT(*) AS all_dogs, SUM(comps > 1) AS ranked, SUM(entries > 0) AS entered, SUM(entries = 0) AS none
           FROM (SELECT d.id, COUNT(DISTINCT e.competition_id) AS comps, COUNT(e.id) AS entries' . $sql . ') AS t',
        $params
    )->fetch();

    [$sql, $params] = dog_search_parts(['breeds' => []] + $filters);
    $breeds = dog_search_run(
        $pdo,
        'SELECT breed_id, COUNT(*) FROM (SELECT d.id, d.breed_id' . $sql . ') AS t GROUP BY breed_id',
        $params
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    return [
        'status' => ['all' => (int) $row['all_dogs'], 'ranked' => (int) $row['ranked'], 'entered' => (int) $row['entered'], 'none' => (int) $row['none']],
        'breeds' => array_map('intval', $breeds),
    ];
}

// The data writes UK numbers many ways: +44(0)4379 865138, (0955) 026 9515, 0372881227.
// Show them all one way, 04379 865138; anything that is not a 0-led number is left as stored.
function phone(string $phone): string
{
    $digits = preg_replace('/^\+440?/', '0', preg_replace('/[\s().-]/', '', $phone));

    return preg_match('/^0\d{8,10}$/', $digits) ? substr($digits, 0, 5) . ' ' . substr($digits, 5) : $phone;
}

// mailto: target with everything but the @ percent-encoded.
function mailto(string $email): string
{
    return 'mailto:' . str_replace('%40', '@', rawurlencode($email));
}
