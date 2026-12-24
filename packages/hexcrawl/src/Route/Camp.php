<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Place\MapScale;

/**
 * Where a party stops after a distance walked along its route, bend after bend: not the distance as the crow flies, nor
 * the cost of the terrain.
 */
final readonly class Camp
{
    /**
     * @param Axial $hex    the last hexagon reached
     * @param int   $index  its index on the route
     * @param int   $beyond the metres walked past its centre towards the next hexagon
     * @param int   $left   the metres left to walk when the route ends first
     */
    private function __construct(public Axial $hex, public int $index, public int $beyond, public int $left)
    {
    }

    /**
     * @param int $metres 0 to {@see Limits::METRES}
     *
     * @throws InvalidMap when the distance is out of its bounds
     */
    public static function after(Route $route, int $metres, MapScale $scale): self
    {
        Limits::check($metres, 0, Limits::METRES, 'A distance in metres');
        $steps = intdiv($metres, $scale->hexMetres);
        $length = $route->length();
        if ($steps >= $length) {
            return new self($route->hexes[$length], $length, 0, $metres - $length * $scale->hexMetres);
        }

        return new self($route->hexes[$steps], $steps, $metres % $scale->hexMetres, 0);
    }
}
