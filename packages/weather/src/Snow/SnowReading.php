<?php

declare(strict_types=1);

namespace Tilttek\Weather\Snow;

use Tilttek\Weather\Exception\InvalidReading;

/**
 * The snow measured at a place — a shelter, a pass — and how far that place is from the spot of the estimate. The
 * distance is the application's, in the unit of its map: kilometres, hexes or days of walk.
 */
final readonly class SnowReading
{
    /**
     * The deepest snow, in centimetres.
     */
    public const int DEPTH = 10_000;

    /**
     * @param string $place the application's name or identifier of the place
     * @param float  $depth in centimetres
     *
     * @throws InvalidReading when the depth is not from 0 to 10 000, or the distance is negative or not finite
     */
    public function __construct(public string $place, public float $depth, public float $distance)
    {
        // NAN fails every comparison, so each check says what is taken rather than what is refused.
        if (!($depth >= 0.0) || !($depth <= self::DEPTH)) {
            throw InvalidReading::because(\sprintf('The depth of the snow is from 0 to %d centimetres.', self::DEPTH));
        }

        if (!($distance >= 0.0) || !is_finite($distance)) {
            throw InvalidReading::because('The distance of a reading is a finite number, 0 or more.');
        }
    }
}
