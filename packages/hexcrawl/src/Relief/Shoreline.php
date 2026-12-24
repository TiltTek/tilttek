<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;

/**
 * The sea level of a height map, and the land above it: a hexagon is land when its altitude is above the level.
 *
 * Moving the level changes the share of land without drawing the relief again: the same altitudes give an archipelago
 * or a continent, to compare side by side before placing the places of a campaign.
 */
final readonly class Shoreline
{
    private function __construct(public HeightMap $map, public int $seaLevel)
    {
    }

    public static function atLevel(HeightMap $map, int $seaLevel): self
    {
        return new self($map, $seaLevel);
    }

    /**
     * The level whose land is nearest the share asked for. Hexagons of the same altitude are all land or all sea, so
     * the share reached may differ from the one asked; between two levels as near, the one with more land wins.
     *
     * @param int $percent the share of land, 0 to 100
     *
     * @throws InvalidMap when the share is not 0 to 100
     */
    public static function forLandShare(HeightMap $map, int $percent): self
    {
        if ($percent < 0 || $percent > 100) {
            throw InvalidMap::because(\sprintf('A share of land is 0 to 100 percent, %d given.', $percent));
        }

        $altitudes = $map->altitudes();
        sort($altitudes);
        $count = \count($altitudes);
        $wanted = intdiv($count * $percent + 50, 100);
        if (0 === $wanted) {
            return new self($map, $altitudes[$count - 1]);
        }

        // The lowest land hexagon of an exact share; its altitude either joins the land or the sea.
        $threshold = $altitudes[$count - $wanted];
        $withThreshold = \count(array_filter($altitudes, static fn (int $altitude): bool => $altitude >= $threshold));
        $withoutThreshold = \count(array_filter($altitudes, static fn (int $altitude): bool => $altitude > $threshold));

        return new self($map, $withThreshold - $wanted <= $wanted - $withoutThreshold ? $threshold - 1 : $threshold);
    }

    /**
     * @throws InvalidMap when the hexagon is outside the map
     */
    public function isLand(Axial $hex): bool
    {
        return $this->map->altitudeAt($hex) > $this->seaLevel;
    }

    /**
     * The land hexagons, row by row.
     *
     * @return list<Axial>
     */
    public function land(): array
    {
        return array_values(array_filter($this->map->hexes(), $this->isLand(...)));
    }

    /**
     * The share of land reached, in whole percent rounded down.
     */
    public function landShare(): int
    {
        return intdiv(100 * \count($this->land()), \count($this->map->hexes()));
    }
}
