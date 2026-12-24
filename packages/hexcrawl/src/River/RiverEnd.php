<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\River;

/**
 * Where a river stops.
 */
enum RiverEnd: string
{
    /** It reached a hexagon at or below the sea level. */
    case Sea = 'sea';

    /** Every neighbour is higher: a basin, where the game master places a lake or a sinkhole. */
    case Pit = 'pit';

    /** No neighbour is lower, but one is as high: a flat, where the water spreads into a marsh. */
    case Flat = 'flat';

    /** A hexagon on the side of the map, none of whose neighbours on the map is lower: the river is taken to leave it. */
    case Edge = 'edge';
}
