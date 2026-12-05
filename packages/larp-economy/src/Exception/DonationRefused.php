<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Exception;

use DomainException;
use Throwable;

/**
 * A step of a donation drive the need or the pledge does not allow: a closed need, a pledge in another state, more
 * than what remains.
 */
final class DonationRefused extends DomainException implements LarpEconomyExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
