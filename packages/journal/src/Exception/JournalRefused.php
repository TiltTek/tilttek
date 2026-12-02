<?php

declare(strict_types=1);

namespace Tilttek\Journal\Exception;

use DomainException;

/**
 * A call well formed but not allowed: an entry published with a block still proposed, a secret of another campaign, a
 * journal full.
 */
final class JournalRefused extends DomainException implements JournalExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
