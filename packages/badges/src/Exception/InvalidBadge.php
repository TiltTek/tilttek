<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A value the library refuses: a badge, a criterion, a tier, a catalog, a progress, an award, a profile, a client or a
 * set that does not hold together.
 */
final class InvalidBadge extends InvalidArgumentException implements BadgesException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
