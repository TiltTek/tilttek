<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Relief\HeightMap;

/**
 * The metres a route climbs and descends in all, each summed apart: two routes between the same places at the same
 * altitude may differ by a pass the party climbs and comes down from. The altitudes are those of the map, or those the
 * game master declared, never smoothed.
 */
final readonly class Climb
{
    private function __construct(public int $ascent, public int $descent)
    {
    }

    /**
     * @param list<int> $altitudes in the order of the route, each at most {@see Limits::ALTITUDE} below or above zero
     *
     * @throws InvalidMap when an altitude is out of its bounds
     */
    public static function ofAltitudes(array $altitudes): self
    {
        foreach ($altitudes as $altitude) {
            Limits::check($altitude, -Limits::ALTITUDE, Limits::ALTITUDE, 'An altitude of a route');
        }

        $ascent = 0;
        $descent = 0;
        foreach (\array_slice($altitudes, 1) as $index => $altitude) {
            $change = $altitude - $altitudes[$index];
            $ascent += max($change, 0);
            $descent += max(-$change, 0);
        }

        return new self($ascent, $descent);
    }

    /**
     * @throws InvalidMap when a hexagon of the route is outside the map
     */
    public static function along(HeightMap $map, Route $route): self
    {
        return self::ofAltitudes(array_map($map->altitudeAt(...), $route->hexes));
    }
}
