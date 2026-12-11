<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a text too long or blank, a count out of its range,
 * counts by stage that do not add up, a collection past its limits.
 */
final class InvalidMiniature extends InvalidArgumentException implements MinisExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
