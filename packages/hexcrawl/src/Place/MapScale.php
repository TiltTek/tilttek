<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Plane;

/**
 * What a hexagon measures on a map, and how it stands: `OffsetLayout::orientation()` of `tilttek/grid` gives the
 * orientation of a height map.
 */
final readonly class MapScale
{
    /**
     * @param int $hexMetres the metres between the centres of two neighbours, 1 to {@see Limits::HEX_METRES}
     *
     * @throws InvalidMap when the metres are out of their bounds
     */
    public function __construct(public Orientation $orientation, public int $hexMetres)
    {
        Limits::check($hexMetres, 1, Limits::HEX_METRES, 'The metres of a hexagon');
    }

    /**
     * Whether two places are at most a distance apart as the crow flies, from centre to centre. The squares compare as
     * whole numbers, so a place exactly at the distance is within it.
     *
     * @throws InvalidMap when the distance is not 0 to {@see Limits::METRES}, or a place is too far from the origin
     */
    public function isWithin(Axial $a, Axial $b, int $metres): bool
    {
        Limits::check($metres, 0, Limits::METRES, 'A distance in metres');
        $squaredSteps = Plane::squaredSteps(Limits::hex($a, 'a place'), Limits::hex($b, 'a place'));

        return $squaredSteps * $this->hexMetres * $this->hexMetres <= $metres * $metres;
    }
}
