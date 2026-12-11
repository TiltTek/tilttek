<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Exception;

use DomainException;

/**
 * No miniature has the identifier, or none the member may see.
 */
final class MiniatureNotFound extends DomainException implements MinisExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No miniature "%s".', $id));
    }
}
