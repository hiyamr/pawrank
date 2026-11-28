<?php
declare(strict_types=1);

// Rank cell content: a rosette picture under the number for places 1 to 4, a plain number after that.
function rank_badge(int $rank): string
{
    return $rank > 4 ? '<span class="rank">' . $rank . '</span>'
        : '<span class="rank placed placed-' . $rank . '"><img src="assets/rosettes/' . $rank . '.svg" alt="" width="40" height="50"><span>' . $rank . '</span></span>';
}

// The drawing for a breed: "Bull Terrier" is assets/dogs/bull-terrier.svg.
// A breed with no drawing of its own gets the mongrel.
function dog_file(string $breed): string
{
    $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($breed)), '-');

    return is_file(dirname(__DIR__) . "/assets/dogs/$key.svg") ? "assets/dogs/$key.svg" : 'assets/dogs/mongrel.svg';
}

// A breed's drawing as a small picture, for lists.
function dog_img(string $breed): string
{
    return '<img class="dog" src="' . dog_file($breed) . '" alt="" width="42" height="33">';
}

// A breed's drawing placed straight into the page. The stage and the sign-in pages need this:
// the stylesheet can only wag a tail, open a mouth or lift a leg when the drawing is part of the page.
function dog_inline(string $breed): string
{
    return file_get_contents(dirname(__DIR__) . '/' . dog_file($breed));
}

// Score to two decimal places, the one format used across the site.
function score(string|float $average): string
{
    return number_format((float) $average, 2);
}
