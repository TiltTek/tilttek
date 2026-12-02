<?php

declare(strict_types=1);

namespace Tilttek\Journal\Event;

/**
 * A published entry went back to a draft.
 */
final readonly class EntryWithdrawn implements JournalEventInterface
{
    public function __construct(public string $entry, public string $journal)
    {
    }
}
