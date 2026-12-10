<?php

declare(strict_types=1);

namespace Tilttek\Travel\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an identifier out of its shape, a number out of its bounds, rules that leave a pace
 * out, a journey too long to plan, stages played out of order or back in time.
 */
final class InvalidTravel extends InvalidArgumentException implements TravelExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
