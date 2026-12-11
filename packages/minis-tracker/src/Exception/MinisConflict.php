<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Exception;

use DomainException;

/**
 * A change the collection cannot take in its current state: an identifier already taken, fewer models at a stage than
 * the ones moved, or a miniature another writer saved first.
 */
final class MinisConflict extends DomainException implements MinisExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
