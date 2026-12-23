<?php

declare(strict_types=1);

namespace Tilttek\Weather\Wind;

use Tilttek\Weather\Exception\InvalidReading;

/**
 * The direction that sums up several watches: the circular mean of the winds, each a vector as long as its watch, so
 * that 350° and 10° give the north rather than the south. Winds that cancel one another have no prevailing direction.
 */
final readonly class PrevailingWind
{
    /**
     * The most readings summed up at once.
     */
    public const int READINGS = 10_000;

    /**
     * The steadiness under which the winds cancel one another: what is left is the rounding of the sines and cosines.
     */
    public const float CANCELLED = 1e-9;

    /**
     * @param ?float            $from       the direction the wind came from, in degrees from 0 up to but not including 360, or
     *                                      null when none prevails
     * @param float             $steadiness from 0, winds that cancel one another, to 1, always the same direction; near 0, the
     *                                      direction means little, and an application may choose to show none
     * @param list<WindReading> $readings   as they were given
     */
    private function __construct(public ?float $from, public float $steadiness, public array $readings)
    {
    }

    /**
     * @param list<WindReading> $readings
     *
     * @throws InvalidReading when there are no readings, or too many
     */
    public static function of(array $readings): self
    {
        if ([] === $readings || \count($readings) > self::READINGS) {
            throw InvalidReading::because(\sprintf('A prevailing wind sums up 1 to %d readings.', self::READINGS));
        }

        $north = 0.0;
        $east = 0.0;
        $duration = 0.0;

        foreach ($readings as $reading) {
            $angle = deg2rad($reading->from);
            $north += $reading->duration * cos($angle);
            $east += $reading->duration * sin($angle);
            $duration += $reading->duration;
        }

        $steadiness = min(1.0, hypot($north, $east) / $duration);

        if ($steadiness < self::CANCELLED) {
            return new self(null, 0.0, $readings);
        }

        // Rounded before it is brought within 0 to 360, so that a hair west of the north is the north, not 360.
        $degrees = round(rad2deg(atan2($east, $north)), 6);

        return new self($degrees < 0.0 ? $degrees + 360.0 : abs($degrees), $steadiness, $readings);
    }

    public function point(): ?CompassPoint
    {
        return null === $this->from ? null : CompassPoint::of($this->from);
    }
}
