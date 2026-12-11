<?php

declare(strict_types=1);

namespace Tilttek\Badges\Exception;

use OutOfBoundsException;

/**
 * A set code the catalog does not declare.
 */
final class UnknownBadgeSet extends OutOfBoundsException implements BadgesException
{
    public static function named(string $code): self
    {
        return new self(\sprintf('No set of badges is named "%s".', $code));
    }
}
