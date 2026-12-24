<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;

/**
 * A stretch of land where tracks lie close together: its hexagons, each once, and the tracks found on them.
 */
final readonly class EncounterZone
{
    /**
     * @param list<Axial> $hexes  row by row
     * @param list<Axial> $tracks in the order they were given
     */
    public function __construct(public array $hexes, public array $tracks)
    {
    }
}
