<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Relief;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Limits as GridLimits;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Plane;

/**
 * A slope drawn between three places of known altitude, to read the altitude of a refuge that stands on it.
 */
final readonly class Facet
{
    /**
     * @param int $altitudeA in metres, at most {@see Limits::ALTITUDE} below or above zero, like the two others
     *
     * @throws InvalidMap when the three places are in line, one is too far from the origin, or an altitude is out of
     *                    its bounds
     */
    public function __construct(
        public Axial $a,
        public int $altitudeA,
        public Axial $b,
        public int $altitudeB,
        public Axial $c,
        public int $altitudeC,
    ) {
        foreach ([[$a, $altitudeA], [$b, $altitudeB], [$c, $altitudeC]] as [$hex, $altitude]) {
            Limits::hex($hex, 'a facet');
            Limits::check($altitude, -Limits::ALTITUDE, Limits::ALTITUDE, 'The altitude of a facet');
        }

        if (0 === Plane::turn($a, $b, $c)) {
            throw InvalidMap::because(\sprintf('The places %s, %s and %s are in line: choose another facet.', $a->key(), $b->key(), $c->key()));
        }
    }

    /**
     * The altitude of a place inside the facet or on its sides, in proportion of its corners, to the nearest metre, a
     * half rounded up. Beyond the sides nothing is known of the slope: the place is refused.
     *
     * @throws InvalidMap when the place is outside the facet or too far from the origin
     */
    public function altitudeAt(Axial $place): int
    {
        $weights = Plane::weights($this->a, $this->b, $this->c, Limits::hex($place, 'a place'));
        if (min($weights) < 0) {
            throw InvalidMap::because(\sprintf('The place %s is outside the facet.', $place->key()));
        }

        return GridLimits::roundHalfUp(
            $weights[0] * $this->altitudeA + $weights[1] * $this->altitudeB + $weights[2] * $this->altitudeC,
            array_sum($weights),
        );
    }
}
