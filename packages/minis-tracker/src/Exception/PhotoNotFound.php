<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Exception;

use DomainException;

/**
 * No photo has the identifier, or none the member may see.
 */
final class PhotoNotFound extends DomainException implements MinisExceptionInterface
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('No photo "%s".', $id));
    }
}
