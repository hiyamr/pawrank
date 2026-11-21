<?php
declare(strict_types=1);

// Score to two decimal places, the one format used across the site.
function score(string|float $average): string
{
    return number_format((float) $average, 2);
}
