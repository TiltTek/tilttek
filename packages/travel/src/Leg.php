<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * A stretch of a route over one terrain. Distances are whole metres along the route, never positions on a real map.
 */
final readonly class Leg
{
    /** Ten thousand kilometres: more than any one stretch of a world's road. */
    public const int MAX_METRES = 10_000_000;

    public string $terrain;

    public int $metres;

    public function __construct(string $terrain, int $metres)
    {
        $this->terrain = Guard::slug($terrain, 'A terrain');
        $this->metres = Guard::between($metres, 1, self::MAX_METRES, 'The metres of a leg');
    }
}
