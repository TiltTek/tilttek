<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A value of a draft, a release, a homebrew, a subscription, a search or a call is out of its shape or its bounds.
 */
final class InvalidHomebrew extends InvalidArgumentException implements HomebrewException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
