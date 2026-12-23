<?php

declare(strict_types=1);

namespace Tilttek\Weather\Wind;

use Tilttek\Weather\Exception\InvalidReading;

/**
 * The direction a wind came from during a watch, and how long the watch lasted.
 */
final readonly class WindReading
{
    /**
     * The longest watch, in the unit the application counts in.
     */
    public const int DURATION = 1_000_000;

    /**
     * From 0, the north, up to but not including 360, clockwise.
     */
    public float $from;

    /**
     * @param float $from     in degrees, from 0 to 360, which is the north again
     * @param float $duration how much the reading counts beside the others: its hours, or 1 for watches of one length
     *
     * @throws InvalidReading when the direction is not from 0 to 360, or the duration is not above 0 and up to 1 000 000
     */
    public function __construct(float $from, public float $duration = 1.0)
    {
        // NAN fails every comparison, so each check says what is taken rather than what is refused.
        if (!($from >= 0.0) || !($from <= 360.0)) {
            throw InvalidReading::because('The direction of a wind is from 0 to 360 degrees.');
        }

        if (!($duration > 0.0) || !($duration <= self::DURATION)) {
            throw InvalidReading::because(\sprintf('The duration of a watch is above 0 and up to %d.', self::DURATION));
        }

        $this->from = fmod($from, 360.0);
    }

    public function point(): CompassPoint
    {
        return CompassPoint::of($this->from);
    }
}
