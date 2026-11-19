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
