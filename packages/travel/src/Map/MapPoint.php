<?php

declare(strict_types=1);

namespace Tilttek\Travel\Map;

use Tilttek\Travel\Guard;

/**
 * A spot on the flat map of an invented world: whole metres east and north of an origin the application chooses,
 * negative to the west and the south. Never a latitude and a longitude.
 */
final readonly class MapPoint
{
    /** The girth of the Earth, on either side of the origin. */
    public const int MAX_METRES = 40_000_000;

    public int $east;

    public int $north;

    public function __construct(int $east, int $north)
    {
        $this->east = Guard::between($east, -self::MAX_METRES, self::MAX_METRES, 'The metres east of a point');
        $this->north = Guard::between($north, -self::MAX_METRES, self::MAX_METRES, 'The metres north of a point');
    }

    public function equals(self $other): bool
    {
        return $this->east === $other->east && $this->north === $other->north;
    }

    /**
     * The straight line to another point, to the nearest metre.
     */
    public function metresTo(self $other): int
    {
        return (int) round(sqrt(($other->east - $this->east) ** 2 + ($other->north - $this->north) ** 2));
    }
}
