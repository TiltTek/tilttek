<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Exception;

use DomainException;

/**
 * A move the party cannot take in its current state: an identifier already taken, a character already played, a move
 * out of its stage, or a party another writer saved first.
 */
final class MysteryConflict extends DomainException implements MysteryExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
