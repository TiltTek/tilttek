<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability;

use Tilttek\DiceProbability\Exact\Natural;

/**
 * The faces a set of dice shows without their order, and the number of rolls that give them: 3 and 4 on 2d6, two
 * rolls — 3 then 4, 4 then 3 —, where a double six is one.
 */
final readonly class Combination
{
    /**
     * @param list<int> $faces the value of each die, in ascending order
     * @param Natural   $ways  the equally likely rolls that show these faces
     */
    public function __construct(
        public array $faces,
        public Natural $ways,
    ) {
    }

    public function total(): int
    {
        return array_sum($this->faces);
    }
}
