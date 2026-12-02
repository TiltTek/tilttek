<?php

declare(strict_types=1);

namespace Tilttek\Journal\Exception;

use InvalidArgumentException;

/**
 * A value of an entry, of a block or of a call is out of its shape or its bounds.
 */
final class InvalidJournal extends InvalidArgumentException implements JournalExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
