<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Earth;

use Tilttek\FantasyCalendar\Exception\OutOfRange;

/**
 * A place on Earth, at sea level.
 */
final readonly class Place
{
    /**
     * @param float $latitude  in degrees, from -90, the south pole, to 90
     * @param float $longitude in degrees, from -180 to 180, positive to the east of Greenwich
     *
     * @throws OutOfRange when a coordinate is out of its range
     */
    public function __construct(public float $latitude, public float $longitude)
    {
        // NAN fails every comparison, so the check says what is taken rather than what is refused.
        if (!(abs($latitude) <= 90.0) || !(abs($longitude) <= 180.0)) {
            throw OutOfRange::because('A place lies from -90 to 90 degrees of latitude and from -180 to 180 of longitude.');
        }
    }
}
