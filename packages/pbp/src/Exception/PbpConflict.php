<?php

declare(strict_types=1);

namespace Tilttek\Pbp\Exception;

use DomainException;

/**
 * A change the game cannot take in its current state: an identifier already taken, a scene archived or still open, a
 * post out of turn or dated before the last one, an edit of a post that rolled dice, or a scene another writer saved
 * first.
 */
final class PbpConflict extends DomainException implements PbpExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
