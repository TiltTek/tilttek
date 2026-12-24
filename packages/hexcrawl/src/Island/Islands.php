<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Island;

use Tilttek\Hexcrawl\Relief\Shoreline;

/**
 * The islands of a map at its sea level.
 */
final class Islands
{
    private function __construct()
    {
    }

    /**
     * @param bool $acrossCorners whether two lands that face each other across a corner are one island: the game master
     *                            says if a party may pass between them on foot
     *
     * @return list<Island> in the order of their first hexagon, row by row
     */
    public static function of(Shoreline $shoreline, bool $acrossCorners = false): array
    {
        return array_map(static fn (array $hexes): Island => new Island($hexes), Regions::of($shoreline->land(), $acrossCorners));
    }
}
