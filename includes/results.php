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
