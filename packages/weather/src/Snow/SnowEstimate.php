<?php

declare(strict_types=1);

namespace Tilttek\Weather\Snow;

use Tilttek\Weather\Exception\InvalidReading;

/**
 * The snow at a spot between places where it was measured, each reading counting in inverse proportion to its distance
 * raised to an exponent. On the spot of a reading, the depth is that reading, and is not an estimate.
 */
final readonly class SnowEstimate
{
    /**
     * The most readings of an estimate.
     */
    public const int READINGS = 1000;

    /**
     * The highest exponent: the higher it is, the more the nearest reading counts.
     */
    public const int EXPONENT = 10;

    /**
     * @param float   $depth      in centimetres
     * @param ?string $measuredAt the place of the reading, or null for an estimate
     */
    private function __construct(public float $depth, public ?string $measuredAt)
    {
    }

    /**
     * @param list<SnowReading> $readings
     *
     * @throws InvalidReading when there are no readings or too many, the exponent is out of 1 to 10, or two readings of
     *                        the spot itself give different depths
     */
    public static function between(array $readings, int $exponent = 1): self
    {
        if ([] === $readings || \count($readings) > self::READINGS) {
            throw InvalidReading::because(\sprintf('An estimate of the snow takes 1 to %d readings.', self::READINGS));
        }

        if ($exponent < 1 || $exponent > self::EXPONENT) {
            throw InvalidReading::because(\sprintf('The exponent of the distance is from 1 to %d; it is %d.', self::EXPONENT, $exponent));
        }

        $here = array_values(array_filter($readings, static fn (SnowReading $reading): bool => 0.0 === $reading->distance));

        if ([] !== $here) {
            foreach ($here as $reading) {
                if ($reading->depth !== $here[0]->depth) {
                    throw InvalidReading::because(\sprintf('Two readings of the same spot, "%s" and "%s", give different depths.', $here[0]->place, $reading->place));
                }
            }

            return new self($here[0]->depth, $here[0]->place);
        }

        // Weighed against the nearest reading, whose weight is 1, no distance is too small or too large to divide by.
        $nearest = min(array_map(static fn (SnowReading $reading): float => $reading->distance, $readings));
        $weights = 0.0;
        $sum = 0.0;

        foreach ($readings as $reading) {
            $weight = ($nearest / $reading->distance) ** $exponent;
            $weights += $weight;
            $sum += $weight * $reading->depth;
        }

        return new self($sum / $weights, null);
    }

    public function isMeasured(): bool
    {
        return null !== $this->measuredAt;
    }
}
