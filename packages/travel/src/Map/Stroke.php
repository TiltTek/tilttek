<?php

declare(strict_types=1);

namespace Tilttek\Travel\Map;

/**
 * A straight line to draw on the map.
 */
final readonly class Stroke
{
    public function __construct(public MapPoint $from, public MapPoint $to)
    {
    }
}
