<?php

declare(strict_types=1);

namespace Tilttek\Predictions;

/**
 * The points of a number predicted, in whole numbers: all of them for the right number, then a share that falls evenly
 * with the gap, down to none once the gap reaches the margin of the question, rounded half up.
 */
final class Closeness
{
    public static function points(int $maximum, int $margin, int $gap): int
    {
        return intdiv(2 * $maximum * max(0, $margin - $gap) + $margin, 2 * $margin);
    }
}
