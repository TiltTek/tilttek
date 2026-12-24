<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Offset;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Exception\InvalidMap;

/**
 * The cells of a rectangular map declared row by row, as the printed map numbers its hexagons.
 *
 * @internal
 *
 * @template T
 */
final readonly class MapRows
{
    /**
     * @param list<Axial>      $hexes row by row
     * @param array<string, T> $cells by {@see Axial::key()}
     */
    private function __construct(public int $columns, public int $rows, public array $hexes, public array $cells)
    {
    }

    /**
     * @template C
     *
     * @param list<list<C>> $rows
     *
     * @return self<C>
     *
     * @throws InvalidMap when there is no row, the rows are not of the same length, or the map is too large
     */
    public static function read(OffsetLayout $layout, array $rows): self
    {
        $height = Limits::check(\count($rows), 1, Limits::MAP_SIDE, 'The rows of a map');
        $width = Limits::check(\count($rows[0]), 1, Limits::MAP_SIDE, 'The columns of a map');
        $hexes = [];
        $byKey = [];
        foreach ($rows as $row => $cells) {
            if (\count($cells) !== $width) {
                throw InvalidMap::because(\sprintf('Row %d has %d hexagons, the first row %d.', $row, \count($cells), $width));
            }

            foreach ($cells as $column => $cell) {
                $hex = new Offset($column, $row)->toAxial($layout);
                $hexes[] = $hex;
                $byKey[$hex->key()] = $cell;
            }
        }

        return new self($width, $height, $hexes, $byKey);
    }
}
