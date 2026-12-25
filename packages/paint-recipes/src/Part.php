<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Internal\Guard;

/**
 * A paint of a mix and how much of it goes in, counted in parts of the same size: drops, brushfuls.
 */
final readonly class Part
{
    public const int MAX_PARTS = 100;

    public function __construct(
        public Paint $paint,
        public int $parts = 1,
    ) {
        Guard::range($parts, 1, self::MAX_PARTS, 'The parts of a paint in a mix');
    }
}
