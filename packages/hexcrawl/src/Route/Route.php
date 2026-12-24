<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * The hexagons a party walks through, in order, each a neighbour of the one before.
 */
final readonly class Route
{
    /**
     * @param list<Axial> $hexes
     *
     * @throws InvalidMap when the route is empty, longer than {@see Limits::ROUTE}, or jumps over a hexagon
     */
    public function __construct(public array $hexes)
    {
        Limits::check(\count($hexes), 1, Limits::ROUTE, 'The hexagons of a route');
        foreach ($hexes as $index => $hex) {
            if ($index > 0 && 1 !== $hexes[$index - 1]->distanceTo($hex)) {
                throw InvalidMap::because(\sprintf('Hexagon %d of the route, %s, is not a neighbour of the one before.', $index, $hex->key()));
            }
        }
    }

    /**
     * The steps of the route, the hexagons it walks into after the first.
     */
    public function length(): int
    {
        return \count($this->hexes) - 1;
    }
}
