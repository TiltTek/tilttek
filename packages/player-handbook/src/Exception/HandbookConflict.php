<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Exception;

use DomainException;

/**
 * A change the handbook cannot take: an edition the same as the one in force, or one another writer published first.
 */
final class HandbookConflict extends DomainException implements PlayerHandbookExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
