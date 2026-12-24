<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

/**
 * A route found between two places, and what it costs: the sum of the hexagons walked into, the first left out.
 */
final readonly class Path
{
    public function __construct(public Route $route, public int $cost)
    {
    }
}
