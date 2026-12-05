<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A value the library refuses: a coin system, an amount, a holder, a need, a pledge or a stored form it cannot read.
 */
final class InvalidLarpEconomy extends InvalidArgumentException implements LarpEconomyExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
