<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes;

use Tilttek\PaintRecipes\Exception\InvalidRecipe;

/**
 * Two names a member declares to be the same pot, as when a maker renames its brand or a range. It says nothing of two
 * paints that look alike, and holds for that member only.
 */
final readonly class SamePot
{
    /** The keys of the two paints, whatever their order; up to 1 805 bytes, compared byte for byte. */
    public string $key;

    /**
     * @throws InvalidRecipe when the two names are already one paint
     */
    public function __construct(
        public Paint $paint,
        public Paint $other,
    ) {
        if ($paint->isSameAs($other)) {
            throw InvalidRecipe::because('The two names of a pot differ by more than the case of their letters.');
        }

        $keys = [$paint->key, $other->key];
        sort($keys, \SORT_STRING);
        $this->key = implode("\x1E", $keys);
    }
}
