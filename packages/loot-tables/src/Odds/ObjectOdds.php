<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Odds;

/**
 * One object a table gives — its entries of the same name, whatever their faces — and the faces that give it out of
 * the sides of the die: 4 in 6 for a potion on four faces of a d6.
 */
final readonly class ObjectOdds
{
    /**
     * @param int $faces 1 to the sides of the die
     * @param int $sides 2 to 1000
     */
    public function __construct(
        public string $name,
        public int $faces,
        public int $sides,
    ) {
    }

    /**
     * The chance that one roll gives it, from 0 to 1.
     */
    public function chance(): float
    {
        return $this->faces / $this->sides;
    }
}
