<?php
declare(strict_types=1);

require_once __DIR__ . '/presentation.php';

// The dogs beside the sign-in and registration forms: random breeds from the show's list,
// different on each visit. They are decoration, so screen readers skip them, and if the
// breeds cannot be read a single mongrel stands in rather than the page failing.
function greeters(int $count): string
{
    try {
        $stmt = db()->prepare('SELECT name FROM breeds ORDER BY RAND() LIMIT :n');
        $stmt->bindValue(':n', $count, PDO::PARAM_INT);
        $stmt->execute();
        $breeds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $breeds = [];
    }
    $breeds = $breeds !== [] ? $breeds : ['Mongrel'];

    $html = '<div class="greeters" aria-hidden="true">';
    foreach ($breeds as $breed) {
        $html .= '<div class="greeter">' . dog_inline($breed) . '</div>';
    }

    return $html . '</div>';
}
