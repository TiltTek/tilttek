<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Exception;

use OutOfBoundsException;

/**
 * No contest has this identifier.
 */
final class ContestNotFound extends OutOfBoundsException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No contest "%s".', $id));
    }
}
