<?php
declare(strict_types=1);

// Checks the queries and helpers against the unmodified dump. Command line only.
//   php tests/check.php                      read-only baseline checks
//   PAWRANK_DB=pawrank_test php tests/check.php
//       also runs checks that change data; the database name must end in
//       "_test" and should be a fresh import of the dump (re-import afterwards).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/results.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/presentation.php';

$failed = 0;
function check(string $label, mixed $actual, mixed $expected): void
{
    global $failed;
    $ok = $actual === $expected;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $label
        . ($ok ? '' : "\n      expected " . json_encode($expected) . "\n      actual   " . json_encode($actual)) . "\n";
}
$ids = fn(array $rows): array => array_map(fn($r) => (int) $r['id'], $rows);

$pdo = db();
$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
echo "Database: $dbName\n";

// Baseline: the unmodified cis2360_dog_show_5.sql dump.
check('welcome counts', welcome_counts($pdo), ['owners' => 46, 'dogs' => 142, 'events' => 8]);

$top = top_dogs($pdo);
check('top ten dog ids in order', $ids($top), [12, 107, 142, 135, 252, 24, 174, 4, 154, 294]);
check('unrounded averages', array_map(fn($r) => $r['average'], array_slice($top, 0, 4)), ['10.0000', '9.0000', '8.6667', '8.5000']);

$all = top_dogs($pdo, 1000);
check('36 dogs qualify before the limit', count($all), 36);
check('Daniel (153) excluded: two scores, one competition', in_array(153, $ids($all), true), false);
$by = array_column($all, 'average', 'id');
check('dog 125 averages 1.0 with its zero score included', $by[125] ?? null, '1.0000');
check('phone numbers are shown one way', array_map('phone', ['+44(0)4379 865138', '(0955) 026 9515', '0372881227', '+442436261097', 'n/a']), ['04379 865138', '09550 269515', '03728 81227', '02436 261097', 'n/a']);
check('mailto keeps the mailbox intact', mailto('a.b@example.co.uk'), 'mailto:a.b@example.co.uk');
check('mailto cannot smuggle extra headers', mailto('a@b.c?bcc=x@y.z'), 'mailto:a@b.c%3Fbcc%3Dx@y.z');

// Cartoon dogs: every breed in the data has its own drawing file, and odd input is harmless.
check('every breed in the database has a drawing', array_values(array_filter(array_values(breeds($pdo)), fn($b) => dog_file($b) === 'assets/dogs/mongrel.svg' && $b !== 'Mongrel')), []);
check('breed names map to file names', [dog_file('Great Dane'), dog_file('Boxer')], ['assets/dogs/great-dane.svg', 'assets/dogs/boxer.svg']);
check('an unknown or hostile breed name gets the mongrel, not another file', [dog_file('<script>Unicorn Hound'), dog_file('../../config')], ['assets/dogs/mongrel.svg', 'assets/dogs/mongrel.svg']);
check('rosettes are pictures for places 1 to 4 only', [str_contains(rank_badge(1), 'assets/rosettes/1.svg'), str_contains(rank_badge(5), '<img')], [true, false]);
foreach (array_merge(glob(__DIR__ . '/../assets/dogs/*.svg'), glob(__DIR__ . '/../assets/rosettes/*.svg')) as $file) {
    if (@simplexml_load_file($file) === false) {
        check('drawing is well-formed: ' . basename($file), false, true);
    }
}
// Dog finder: every dog is searchable, filterable and sortable, and the ranking query is separate.
$found = search_dogs($pdo, ['term' => 'emily']);
check('search by name finds both Emilys, in the ranking or not', $ids($found), [12, 14]);
check('search is case-insensitive', count_dogs($pdo, ['term' => 'EMILY']), 2);
check('search by breed name finds every Rottweiler', count_dogs($pdo, ['term' => 'rottweiler']), 14);
check('search matches name or breed (bull)', count_dogs($pdo, ['term' => 'bull']), 25);
$kieran = array_values(array_filter(search_dogs($pdo, ['term' => 'Kieran']), fn($r) => (int) $r['id'] === 1))[0] ?? null;
check('a dog with no entries still appears, with no score', [(int) ($kieran['competitions'] ?? -1), $kieran['average'] ?? 'none'], [0, 'none']);
check('wildcards and quotes are treated as plain text', [count_dogs($pdo, ['term' => '%']), count_dogs($pdo, ['term' => '_']), count_dogs($pdo, ['term' => "' OR '1'='1"])], [0, 0, 0]);
check('no filters covers all 300 dogs', count_dogs($pdo), 300);
check('"qualifies" filter matches the leaderboard rule (36 dogs)', count_dogs($pdo, ['status' => 'ranked']), 36);
check('entered + not entered = all dogs', count_dogs($pdo, ['status' => 'entered']) + count_dogs($pdo, ['status' => 'none']), 300);
check('one breed (Rottweiler is 21)', count_dogs($pdo, ['breeds' => [21]]), 14);
check('several breeds add up', count_dogs($pdo, ['breeds' => [21, 17]]), 14 + count_dogs($pdo, ['breeds' => [17]]));
check('minimum score keeps only dogs at or above it', array_filter(search_dogs($pdo, ['min' => 9.0], 'score_asc', 300), fn($r) => (float) $r['average'] < 9), []);
check('minimum score leaves out dogs with no score', count_dogs($pdo, ['min' => 0.5]) <= 142, true);
check('qualifying dogs by score start with the leaderboard', array_slice($ids(search_dogs($pdo, ['status' => 'ranked'], 'score')), 0, 10), [12, 107, 142, 135, 252, 24, 174, 4, 154, 294]);
$byScore = search_dogs($pdo, [], 'score', 300);
check('highest score first starts with a 10.00', $byScore[0]['average'], '10.0000');
check('dogs with no score sort last', [$byScore[141]['average'] !== null, $byScore[142]['average']], [true, null]);
$owners = array_column(search_dogs($pdo, [], 'owner_desc', 300), 'owner');
$sorted = $owners; rsort($sorted, SORT_FLAG_CASE | SORT_STRING);
check('owner Z to A is in order', $owners, $sorted);
$pageOne = $ids(search_dogs($pdo, [], 'name', 25, 0));
$pageTwo = $ids(search_dogs($pdo, [], 'name', 25, 25));
check('pages do not overlap', [count($pageOne), count($pageTwo), array_intersect($pageOne, $pageTwo)], [25, 25, []]);
check('unknown sort or status keys fall back safely', count(search_dogs($pdo, ['term' => 'emily', 'status' => 'x; DROP TABLE dogs'], 'y')), 2);
$facets = dog_facets($pdo);
check('option counts with no filters', [$facets['status'], $facets['breeds'][21], array_sum($facets['breeds'])], [['all' => 300, 'ranked' => 36, 'entered' => 142, 'none' => 158], 14, 300]);
$facets = dog_facets($pdo, ['breeds' => [21], 'status' => 'ranked']);
check('option counts follow the other filters but not their own group', [$facets['status']['all'], $facets['breeds'][21] === count_dogs($pdo, ['breeds' => [21], 'status' => 'ranked']), array_sum($facets['breeds'])], [14, true, 36]);
check('searching leaves the top ten unchanged', $ids(top_dogs($pdo)), [12, 107, 142, 135, 252, 24, 174, 4, 154, 294]);

// Registration form rules (no database needed).
check('valid registration passes', registration_errors('new_user1', 'longenough', 'longenough'), []);
check('mismatched passwords flagged', array_keys(registration_errors('new_user1', 'longenough', 'different1')), ['confirm']);
check('short password flagged', array_keys(registration_errors('new_user1', 'short', 'short')), ['password']);
check('over-long password flagged', array_keys(registration_errors('new_user1', str_repeat('a', 73), str_repeat('a', 73))), ['password']);
check('username ending in a newline flagged', array_keys(registration_errors("new_user1\n", 'long-enough-1', 'long-enough-1')), ['username']);
check(
    'bad usernames flagged',
    array_map(fn($u) => isset(registration_errors($u, 'longenough', 'longenough')['username']), ['ab', 'has space', '<script>', str_repeat('a', 31)]),
    [true, true, true, true]
);

if (str_ends_with((string) $dbName, '_test')) {
    echo "Data-changing checks on $dbName\n";

    // Accounts: the unique key refuses a second sign-up, whatever the letter case.
    $pdo->exec('DROP TABLE IF EXISTS users');
    check('new account is stored', create_user($pdo, 'check_user', 'longenough'), true);
    check('duplicate username is refused', create_user($pdo, 'CHECK_USER', 'longenough'), false);
    $hash = $pdo->query("SELECT password_hash FROM users WHERE username = 'check_user'")->fetchColumn();
    check('password is stored only as a verifiable hash', [$hash !== 'longenough', password_verify('longenough', $hash)], [true, true]);
    check('owner records are untouched by accounts', (int) $pdo->query('SELECT COUNT(*) FROM owners')->fetchColumn(), 50);

    // Daniel enters a second competition: now eligible, average (8+7+0)/3 = 5.
    $pdo->exec('INSERT INTO entries (competition_id, dog_id, score) VALUES (1, 153, 0)');
    $by = array_column(top_dogs($pdo, 1000), 'average', 'id');
    check('Daniel qualifies after a second competition, zero averaged in', $by[153] ?? null, '5.0000');

    // A new owner with a second dog called Emily, tied on 10.0 with dog 12.
    $pdo->exec("INSERT INTO owners (id, name, address, email, phone) VALUES (51, 'Test <Owner>', 'x', 'test@example.com', '0')");
    $pdo->exec("INSERT INTO dogs (id, name, breed_id, owner_id) VALUES (301, 'Emily', 1, 51)");
    $pdo->exec('INSERT INTO entries (competition_id, dog_id, score) VALUES (1, 301, 10), (2, 301, 10)');
    $top = top_dogs($pdo);
    check('same-name dogs stay separate; tie breaks on lower id', array_slice($ids($top), 0, 2), [12, 301]);
    check('welcome counts follow the data', welcome_counts($pdo), ['owners' => 47, 'dogs' => 143, 'events' => 8]);

    // Fewer than ten, then none.
    $pdo->exec('DELETE FROM entries WHERE dog_id NOT IN (12, 107, 301)');
    check('fewer than ten qualifying dogs', $ids(top_dogs($pdo)), [12, 301, 107]);
    $pdo->exec('DELETE FROM entries');
    check('empty ranking', top_dogs($pdo), []);
    check('empty welcome counts', welcome_counts($pdo), ['owners' => 0, 'dogs' => 0, 'events' => 0]);
}

echo $failed === 0 ? "All checks passed.\n" : "$failed check(s) failed.\n";
exit($failed === 0 ? 0 : 1);
