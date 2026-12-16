<?php

declare(strict_types=1);

namespace Tilttek\Journal\Exception;

use RuntimeException;

/**
 * The entry changed since it was read — saved at another version by another request —: nothing is kept, and the call is
 * made again on what is read anew.
 */
final class JournalConflict extends RuntimeException implements JournalExceptionInterface
{
    public static function entry(string $id): self
    {
        return new self(\sprintf('The entry %s changed since it was read.', $id));
    }

    /**
     * What was read changed between its entries and their blocks every time it was read.
     *
     * @param string $what what was read: an entry, a journal, the entries of an author
     */
    public static function unsettled(string $what): self
    {
        return new self(\sprintf('%s changed each time it was read.', $what));
    }
}
