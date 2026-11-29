<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Exception;

use DomainException;

/**
 * The call is well formed but not allowed as things are: a character that already ended, a campaign it never joined,
 * a return dated before the end, a memorial full.
 */
final class EndingRefused extends DomainException implements CharacterRetirementExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
