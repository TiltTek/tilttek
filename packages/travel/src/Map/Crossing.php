<?php

declare(strict_types=1);

namespace Tilttek\Travel\Map;

use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Leg;

/**
 * A way between two places of a wrapped map. Cut in two by the edge, it is drawn as two strokes and stays one leg: the
 * edge of the paper is no port of call.
 */
final readonly class Crossing
{
    /**
     * @param int          $metres  the whole way, to the nearest metre
     * @param list<Stroke> $strokes in the order they are travelled
     */
    public function __construct(public int $metres, public array $strokes)
    {
    }

    /**
     * @throws InvalidTravel when the way is longer than a leg may be
     */
    public function leg(string $terrain): Leg
    {
        return new Leg($terrain, $this->metres);
    }
}
