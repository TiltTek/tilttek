<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Exception;

use DomainException;

/**
 * A member who may not do this: only the owner changes their miniatures, adds their photos and reads their history.
 */
final class NotAllowed extends DomainException implements MinisExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
