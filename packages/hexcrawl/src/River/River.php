<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\River;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Relief\Shoreline;

/**
 * A river from its source, down the steepest slope, hexagon after hexagon.
 *
 * The six neighbours of a hexagon are all one step away, so the steepest slope is the largest drop; between drops as
 * large, the first neighbour in the order of the directions wins, so that the same map always gives the same river.
 */
final readonly class River
{
    /**
     * @param non-empty-list<Axial> $hexes
     */
    private function __construct(public array $hexes, public RiverEnd $end)
    {
    }

    /**
     * @throws InvalidMap when the source is outside the map or at or below the sea level
     */
    public static function from(Shoreline $shoreline, Axial $source): self
    {
        if (!$shoreline->isLand($source)) {
            throw InvalidMap::because(\sprintf('The source %s is at or below the sea level.', $source->key()));
        }

        $hexes = [$source];
        $current = $source;
        while (true) {
            $next = self::steepestDescent($shoreline, $current);
            if (!$next instanceof Axial) {
                return new self($hexes, self::endAt($shoreline, $current));
            }

            $hexes[] = $next;
            if (!$shoreline->isLand($next)) {
                return new self($hexes, RiverEnd::Sea);
            }

            $current = $next;
        }
    }

    /**
     * The next hexagon of a river from this one, if one is lower.
     */
    public static function steepestDescent(Shoreline $shoreline, Axial $hex): ?Axial
    {
        $map = $shoreline->map;
        $lowest = null;
        $lowestAltitude = $map->altitudeAt($hex);
        foreach ($map->neighborsOf($hex) as $neighbor) {
            $altitude = $map->altitudeAt($neighbor);
            if ($altitude < $lowestAltitude) {
                $lowest = $neighbor;
                $lowestAltitude = $altitude;
            }
        }

        return $lowest;
    }

    /**
     * Why the river stops at a hexagon with no lower neighbour on the map.
     */
    private static function endAt(Shoreline $shoreline, Axial $hex): RiverEnd
    {
        $map = $shoreline->map;
        if (\count($map->neighborsOf($hex)) < 6) {
            return RiverEnd::Edge;
        }

        $altitude = $map->altitudeAt($hex);
        foreach ($map->neighborsOf($hex) as $neighbor) {
            if ($map->altitudeAt($neighbor) === $altitude) {
                return RiverEnd::Flat;
            }
        }

        return RiverEnd::Pit;
    }

    public function contains(Axial $hex): bool
    {
        return array_any($this->hexes, static fn (Axial $riverHex): bool => $riverHex->equals($hex));
    }
}
