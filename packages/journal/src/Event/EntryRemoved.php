<?php

declare(strict_types=1);

namespace Tilttek\Journal\Event;

/**
 * An entry was erased.
 */
final readonly class EntryRemoved implements JournalEventInterface
{
    public function __construct(public string $entry, public string $journal)
    {
    }
}
