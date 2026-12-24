<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\MapRows;

/**
 * The altitude of every hexagon of a rectangular map, in metres, generated or declared by the game master.
 */
final readonly class HeightMap
{
    /**
     * @param list<Axial>        $hexes     row by row
     * @param array<string, int> $altitudes by {@see Axial::key()}
     */
    private function __construct(
        public OffsetLayout $layout,
        public int $columns,
        public int $rows,
        private array $hexes,
        private array $altitudes,
    ) {
    }

    /**
     * @param list<list<int>> $rows the altitudes row by row, as the printed map numbers its hexagons, each at most
     *                              {@see Limits::ALTITUDE} below or above zero
     *
     * @throws InvalidMap when there is no row, the rows are not of the same length, the map is too large, or an
     *                    altitude is out of its bounds
     */
    public static function fromRows(OffsetLayout $layout, array $rows): self
    {
        $map = MapRows::read($layout, $rows);
        foreach ($map->cells as $altitude) {
            Limits::check($altitude, -Limits::ALTITUDE, Limits::ALTITUDE, 'An altitude of a map');
        }

        return new self($layout, $map->columns, $map->rows, $map->hexes, $map->cells);
    }

    public function contains(Axial $hex): bool
    {
        return \array_key_exists($hex->key(), $this->altitudes);
    }

    /**
     * @throws InvalidMap when the hexagon is outside the map
     */
    public function altitudeAt(Axial $hex): int
    {
        return $this->altitudes[$hex->key()] ?? throw InvalidMap::because(\sprintf('The hexagon %s is outside the map.', $hex->key()));
    }

    /**
     * The neighbours of a hexagon that lie on the map, in the order of the directions.
     *
     * @return list<Axial>
     */
    public function neighborsOf(Axial $hex): array
    {
        return array_values(array_filter($hex->neighbors(), $this->contains(...)));
    }

    /**
     * Every altitude, row by row.
     *
     * @return list<int>
     */
    public function altitudes(): array
    {
        return array_values($this->altitudes);
    }

    /**
     * Every hexagon, row by row.
     *
     * @return list<Axial>
     */
    public function hexes(): array
    {
        return $this->hexes;
    }
}
