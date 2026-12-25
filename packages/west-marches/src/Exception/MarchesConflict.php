<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Exception;

use DomainException;

/**
 * A change the campaign cannot take in its current state: an identifier already taken, an outing already taken, played
 * or cancelled, a full party, a character already out on another outing, dead or retired, the last game master leaving,
 * or a record another writer saved first.
 */
final class MarchesConflict extends DomainException implements WestMarchesExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
