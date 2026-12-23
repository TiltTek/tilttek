<?php

declare(strict_types=1);

namespace Tilttek\Weather\Exception;

use InvalidArgumentException;

/**
 * Readings of snow or of wind that cannot be used: a value that is not a number or is out of its range, none at all or
 * too many, or two depths for the same spot.
 */
final class InvalidReading extends InvalidArgumentException implements WeatherException
{
    public static function because(string $problem): self
    {
        return new self($problem);
    }
}
