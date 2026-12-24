<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\River;

use Tilttek\Grid\Hex\Axial;

/**
 * A place where a route steps into a river: the hexagon, its index on the route, and whether a bridge or a ford is
 * already written there.
 */
final readonly class Crossing
{
    public function __construct(public Axial $hex, public int $index, public bool $prepared)
    {
    }
}
