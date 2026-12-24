<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Island\Regions;

/**
 * The belts of vegetation of a map, from the valleys to the summits: each starts at its altitude, included, and ends
 * under the next one.
 */
final readonly class Belts
{
    /**
     * @param string                $lowest the belt under every altitude given
     * @param array<array-key, int> $from   the altitude each other belt starts at, by name, from the lowest to the
     *                                      highest
     *
     * @throws InvalidMap when the altitudes do not rise, or the lowest belt is named twice
     */
    public function __construct(public HeightMap $map, public string $lowest, private array $from)
    {
        if (\array_key_exists($lowest, $from)) {
            throw InvalidMap::because(\sprintf('The belt "%s" is named twice.', $lowest));
        }

        $below = null;
        foreach ($from as $belt => $altitude) {
            if (null !== $below && $altitude <= $below) {
                throw InvalidMap::because(\sprintf('The belt "%s" starts at %d, not above the one before, at %d.', $belt, $altitude, $below));
            }

            $below = $altitude;
        }
    }

    /**
     * @throws InvalidMap when the hexagon is outside the map
     */
    public function at(Axial $hex): string
    {
        $altitude = $this->map->altitudeAt($hex);
        $belt = $this->lowest;
        foreach ($this->from as $name => $start) {
            if ($altitude >= $start) {
                $belt = (string) $name;
            }
        }

        return $belt;
    }

    /**
     * The stretches of a belt, each of neighbouring hexagons: two summits a pass keeps apart are two regions.
     *
     * @return list<non-empty-list<Axial>> in the order of their first hexagon, row by row
     *
     * @throws InvalidMap when the map has no belt of this name
     */
    public function regions(string $belt): array
    {
        if ($belt !== $this->lowest && !\array_key_exists($belt, $this->from)) {
            throw InvalidMap::because(\sprintf('The map has no belt "%s".', $belt));
        }

        return Regions::of(array_filter($this->map->hexes(), fn (Axial $hex): bool => $this->at($hex) === $belt));
    }
}
