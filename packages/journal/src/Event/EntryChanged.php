<?php

declare(strict_types=1);

namespace Tilttek\Journal\Event;

/**
 * The title, the audience, the subject or the blocks of an entry changed.
 */
final readonly class EntryChanged implements JournalEventInterface
{
    public function __construct(public string $entry, public string $journal)
    {
    }
}
