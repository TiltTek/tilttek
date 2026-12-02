<?php

declare(strict_types=1);

namespace Tilttek\Journal\Exception;

use RuntimeException;

/**
 * No entry has the identifier, or its reader may not read it: a draft, or an entry kept from the reader, answers as an
 * entry that is not there.
 */
final class EntryNotFound extends RuntimeException implements JournalExceptionInterface
{
    public static function entry(string $id): self
    {
        return new self(\sprintf('No entry %s.', $id));
    }
}
