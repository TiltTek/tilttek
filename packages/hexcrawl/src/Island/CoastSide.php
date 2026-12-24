<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Island;

use Tilttek\Grid\Hex\Axial;

/**
 * One side of a hexagon of an island, with water or the outside of the map across it.
 */
final readonly class CoastSide
{
    /**
     * @param int $direction the direction of the neighbour across the side, 0 to 5 as {@see Axial::neighbor()} takes it
     */
    public function __construct(public Axial $hex, public int $direction)
    {
    }
}
