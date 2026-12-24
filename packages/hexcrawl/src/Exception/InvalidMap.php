<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: settings out of their bounds, a map without hexagons or with rows of unequal length, a
 * hexagon outside the map, a river source under the sea, a route, a trace or a border too long, a place too far from
 * the origin, a facet whose corners are in line.
 */
final class InvalidMap extends InvalidArgumentException implements HexcrawlExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
